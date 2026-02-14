<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceMemo;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function nextInvoiceNo(): string
    {
        $max = Invoice::query()->max('id');
        $seq = ($max ?? 0) + 1;
        return 'I-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private static function emptyItem(): array
    {
        return ['name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => 0, 'unit' => ''];
    }

    private static function padItemsToFourteen(array $items): array
    {
        $empty = self::emptyItem();
        while (count($items) < 14) {
            $items[] = $empty;
        }
        return array_slice($items, 0, 14);
    }

    private function calcTotals(array $items, int $taxRate): array
    {
        $subtotal = 0;
        foreach ($items as $row) {
            $qty = (int) ($row['quantity'] ?? 0);
            $price = (int) ($row['unit_price'] ?? 0);
            $subtotal += $qty * $price;
        }
        $tax = (int) floor($subtotal * $taxRate / 100);
        $total = $subtotal + $tax;
        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'tax_rate' => $taxRate,
        ];
    }

    public function index(Request $request)
    {
        $query = Invoice::query()
            ->with('company:id,name')
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->company_id))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($q2) use ($v) {
                    $like = '%' . $v . '%';
                    $q2->where('invoice_no', 'like', $like)
                        ->orWhere('title', 'like', $like)
                        ->orWhere('message', 'like', $like)
                        ->orWhere('note', 'like', $like)
                        ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $like))
                        ->orWhereHas('items', fn ($item) => $item->where('name', 'like', $like)->orWhere('description', 'like', $like));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

        $invoices = $query->paginate(15)->withQueryString();
        $companies = Company::orderBy('name')->get(['id', 'name'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()->all();

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'companies' => $companies,
            'filters' => $request->only('q', 'status', 'company_id'),
            'statusOptions' => [
                ['value' => '', 'label' => 'すべて'],
                ['value' => Invoice::STATUS_DRAFT, 'label' => '下書き'],
                ['value' => Invoice::STATUS_SENT, 'label' => '送付済'],
                ['value' => Invoice::STATUS_PAID, 'label' => '入金済'],
            ],
        ]);
    }

    public function create()
    {
        $companies = Company::orderBy('name')->get(['id', 'name']);
        $invoice = [
            'invoice_no' => $this->nextInvoiceNo(),
            'company_id' => null,
            'issue_date' => now()->format('Y-m-d'),
            'due_date' => null,
            'title' => '',
            'message' => '',
            'note' => '',
            'tax_rate' => 10,
            'status' => Invoice::STATUS_DRAFT,
            'visible_columns' => ['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'],
            'items' => array_map(fn () => ['name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => 0, 'unit' => ''], array_fill(0, 14, null)),
        ];

        return Inertia::render('Invoices/Edit', [
            'mode' => 'create',
            'companies' => $companies,
            'invoice' => $invoice,
            'statusOptions' => [
                ['value' => Invoice::STATUS_DRAFT, 'label' => '下書き'],
                ['value' => Invoice::STATUS_SENT, 'label' => '送付済'],
                ['value' => Invoice::STATUS_PAID, 'label' => '入金済'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_no' => 'required|string|max:50|unique:invoices,invoice_no',
            'company_id' => 'required|exists:companies,id',
            'issue_date' => 'required|date',
            'due_date' => 'nullable|date',
            'title' => 'nullable|string|max:255',
            'message' => 'nullable|string',
            'note' => 'nullable|string',
            'tax_rate' => 'required|integer|min:0|max:100',
            'status' => ['required', Rule::in([Invoice::STATUS_DRAFT, Invoice::STATUS_SENT, Invoice::STATUS_PAID])],
            'visible_columns' => ['nullable', 'array'],
            'visible_columns.*' => ['string', Rule::in(['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'])],
            'items' => 'required|array|min:1',
            'items.*.name' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string',
            'items.*.quantity' => 'required|integer|min:0',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.unit' => 'nullable|string|max:50',
            'pdf' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $visibleColumns = isset($validated['visible_columns']) && is_array($validated['visible_columns']) && count($validated['visible_columns']) > 0
            ? array_values(array_intersect(['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'], $validated['visible_columns']))
            : null;

        $invoice = DB::transaction(function () use ($validated, $visibleColumns) {
            $invoice = Invoice::create([
                'invoice_no' => $validated['invoice_no'],
                'company_id' => $validated['company_id'],
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'] ?? null,
                'title' => $validated['title'] ?? '',
                'message' => $validated['message'] ?? '',
                'note' => $validated['note'] ?? '',
                'tax_rate' => $validated['tax_rate'],
                'status' => $validated['status'],
                'visible_columns' => $visibleColumns,
            ]);
            foreach ($validated['items'] as $sort => $row) {
                if (trim((string) ($row['name'] ?? '')) === '') {
                    continue;
                }
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'sort' => $sort,
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'unit_price' => (int) ($row['unit_price'] ?? 0),
                    'unit' => $row['unit'] ?? null,
                ]);
            }
            return $invoice;
        });

        if ($request->hasFile('pdf')) {
            $dir = 'invoices';
            $filename = $invoice->id . '.pdf';
            $request->file('pdf')->storeAs($dir, $filename, 'public');
            $invoice->update(['pdf_path' => $dir . '/' . $filename]);
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', '請求書を登録しました。');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['company:id,name', 'items']);
        $invoiceArray = [
            'id' => $invoice->id,
            'invoice_no' => $invoice->invoice_no,
            'company_id' => $invoice->company_id,
            'company' => $invoice->company ? ['id' => $invoice->company->id, 'name' => $invoice->company->name] : null,
            'issue_date' => $invoice->issue_date->format('Y-m-d'),
            'due_date' => $invoice->due_date?->format('Y-m-d'),
            'title' => $invoice->title,
            'message' => $invoice->message,
            'note' => $invoice->note,
            'tax_rate' => $invoice->tax_rate,
            'status' => $invoice->status ?? Invoice::STATUS_DRAFT,
            'pdf_path' => $invoice->pdf_path,
            'visible_columns' => $invoice->visible_columns,
            'items' => self::padItemsToFourteen($invoice->items->map(fn ($i) => [
                'name' => $i->name,
                'description' => $i->description ?? '',
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'unit' => $i->unit ?? '',
            ])->values()->all()),
        ];

        $linkedEstimate = null;
        if ($invoice->estimate_id) {
            $estimate = Estimate::with(['company:id,name', 'items'])->find($invoice->estimate_id);
            if ($estimate) {
                $estimateItemsArray = [];
                foreach ($estimate->items as $i) {
                    $estimateItemsArray[] = [
                        'name' => $i->name,
                        'description' => $i->description ?? '',
                        'quantity' => $i->quantity,
                        'unit_price' => $i->unit_price,
                        'unit' => $i->unit ?? '',
                    ];
                }
                $linkedEstimate = [
                    'id' => $estimate->id,
                    'estimate_no' => $estimate->estimate_no,
                    'issue_date' => $estimate->issue_date->format('Y-m-d'),
                    'valid_until' => $estimate->valid_until?->format('Y-m-d'),
                    'title' => $estimate->title,
                    'message' => $estimate->message ?? '',
                    'note' => $estimate->note ?? '',
                    'tax_rate' => $estimate->tax_rate,
                    'company' => $estimate->company ? ['id' => $estimate->company->id, 'name' => $estimate->company->name] : null,
                    'items' => self::padEstimateItemsToFourteen($estimateItemsArray),
                ];
            }
        }

        $memos = $invoice->memos()->get()->map(fn ($m) => [
            'id' => $m->id,
            'body' => $m->body,
            'created_at' => $m->created_at->format('Y-m-d H:i'),
        ])->values()->all();

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoiceArray,
            'linkedEstimate' => $linkedEstimate,
            'memos' => $memos,
        ]);
    }

    public function storeMemo(Request $request, Invoice $invoice)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);
        InvoiceMemo::create([
            'invoice_id' => $invoice->id,
            'body' => $validated['body'],
        ]);
        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'メモを登録しました。');
    }

    public function updateMemo(Request $request, Invoice $invoice, InvoiceMemo $memo)
    {
        abort_if($memo->invoice_id !== $invoice->id, 404);
        $validated = $request->validate(['body' => 'required|string|max:5000']);
        $memo->update(['body' => $validated['body']]);
        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'メモを更新しました。');
    }

    public function destroyMemo(Invoice $invoice, InvoiceMemo $memo)
    {
        abort_if($memo->invoice_id !== $invoice->id, 404);
        $memo->delete();
        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'メモを削除しました。');
    }

    private static function padEstimateItemsToFourteen(array $items): array
    {
        $empty = ['name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => 0, 'unit' => ''];
        while (count($items) < 14) {
            $items[] = $empty;
        }
        return array_slice($items, 0, 14);
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['company:id,name', 'items']);
        $companies = Company::orderBy('name')->get(['id', 'name']);
        $invoiceArray = [
            'id' => $invoice->id,
            'invoice_no' => $invoice->invoice_no,
            'company_id' => $invoice->company_id,
            'issue_date' => $invoice->issue_date->format('Y-m-d'),
            'due_date' => $invoice->due_date?->format('Y-m-d'),
            'title' => $invoice->title,
            'message' => $invoice->message,
            'note' => $invoice->note,
            'tax_rate' => $invoice->tax_rate,
            'status' => $invoice->status ?? Invoice::STATUS_DRAFT,
            'pdf_path' => $invoice->pdf_path,
            'items' => self::padItemsToFourteen($invoice->items->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'description' => $i->description ?? '',
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'unit' => $i->unit ?? '',
            ])->values()->all()),
        ];

        $linkedEstimate = null;
        if ($invoice->estimate_id) {
            $estimate = Estimate::with(['company:id,name', 'items'])->find($invoice->estimate_id);
            if ($estimate) {
                $estimateItemsArray = [];
                foreach ($estimate->items as $i) {
                    $estimateItemsArray[] = [
                        'name' => $i->name,
                        'description' => $i->description ?? '',
                        'quantity' => $i->quantity,
                        'unit_price' => $i->unit_price,
                        'unit' => $i->unit ?? '',
                    ];
                }
                $linkedEstimate = [
                    'id' => $estimate->id,
                    'estimate_no' => $estimate->estimate_no,
                    'issue_date' => $estimate->issue_date->format('Y-m-d'),
                    'valid_until' => $estimate->valid_until?->format('Y-m-d'),
                    'title' => $estimate->title,
                    'message' => $estimate->message ?? '',
                    'note' => $estimate->note ?? '',
                    'tax_rate' => $estimate->tax_rate,
                    'company' => $estimate->company ? ['id' => $estimate->company->id, 'name' => $estimate->company->name] : null,
                    'items' => self::padEstimateItemsToFourteen($estimateItemsArray),
                ];
            }
        }

        return Inertia::render('Invoices/Edit', [
            'mode' => 'edit',
            'companies' => $companies,
            'invoice' => $invoiceArray,
            'linkedEstimate' => $linkedEstimate,
            'statusOptions' => [
                ['value' => Invoice::STATUS_DRAFT, 'label' => '下書き'],
                ['value' => Invoice::STATUS_SENT, 'label' => '送付済'],
                ['value' => Invoice::STATUS_PAID, 'label' => '入金済'],
            ],
        ]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'invoice_no' => 'required|string|max:50|unique:invoices,invoice_no,' . $invoice->id,
            'company_id' => 'required|exists:companies,id',
            'issue_date' => 'required|date',
            'due_date' => 'nullable|date',
            'title' => 'nullable|string|max:255',
            'message' => 'nullable|string',
            'note' => 'nullable|string',
            'tax_rate' => 'required|integer|min:0|max:100',
            'status' => ['required', Rule::in([Invoice::STATUS_DRAFT, Invoice::STATUS_SENT, Invoice::STATUS_PAID])],
            'visible_columns' => ['nullable', 'array'],
            'visible_columns.*' => ['string', Rule::in(['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'])],
            'items' => 'required|array|min:1',
            'items.*.name' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string',
            'items.*.quantity' => 'required|integer|min:0',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.unit' => 'nullable|string|max:50',
        ]);

        $visibleColumns = isset($validated['visible_columns']) && is_array($validated['visible_columns']) && count($validated['visible_columns']) > 0
            ? array_values(array_intersect(['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'], $validated['visible_columns']))
            : null;

        DB::transaction(function () use ($invoice, $validated, $visibleColumns) {
            $invoice->update([
                'invoice_no' => $validated['invoice_no'],
                'company_id' => $validated['company_id'],
                'issue_date' => $validated['issue_date'],
                'due_date' => $validated['due_date'] ?? null,
                'title' => $validated['title'] ?? '',
                'message' => $validated['message'] ?? '',
                'note' => $validated['note'] ?? '',
                'tax_rate' => $validated['tax_rate'],
                'status' => $validated['status'],
                'visible_columns' => $visibleColumns,
            ]);
            $invoice->items()->delete();
            foreach ($validated['items'] as $sort => $row) {
                if (trim((string) ($row['name'] ?? '')) === '') {
                    continue;
                }
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'sort' => $sort,
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'unit_price' => (int) ($row['unit_price'] ?? 0),
                    'unit' => $row['unit'] ?? null,
                ]);
            }
        });

        return redirect()->route('invoices.show', $invoice)
            ->with('success', '請求書を更新しました。');
    }

    public function duplicate(Invoice $invoice)
    {
        $invoice->load('items');
        $newInvoice = DB::transaction(function () use ($invoice) {
            $newInvoice = Invoice::create([
                'invoice_no' => $this->nextInvoiceNo(),
                'company_id' => $invoice->company_id,
                'issue_date' => now(),
                'due_date' => $invoice->due_date,
                'title' => $invoice->title,
                'message' => $invoice->message,
                'note' => $invoice->note,
                'tax_rate' => $invoice->tax_rate,
                'status' => Invoice::STATUS_DRAFT,
                'visible_columns' => $invoice->visible_columns,
            ]);
            foreach ($invoice->items as $item) {
                InvoiceItem::create([
                    'invoice_id' => $newInvoice->id,
                    'sort' => $item->sort,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'unit' => $item->unit,
                ]);
            }
            return $newInvoice;
        });

        return redirect()->route('invoices.show', $newInvoice)
            ->with('success', '請求書を複製しました。');
    }

    public function uploadPdf(Request $request, Invoice $invoice)
    {
        $request->validate(['pdf' => 'required|file|mimes:pdf|max:10240']);

        $dir = 'invoices';
        $filename = $invoice->id . '.pdf';
        if ($invoice->pdf_path && Storage::disk('public')->exists($invoice->pdf_path)) {
            Storage::disk('public')->delete($invoice->pdf_path);
        }
        $request->file('pdf')->storeAs($dir, $filename, 'public');
        $invoice->update(['pdf_path' => $dir . '/' . $filename]);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'PDFをアップロードしました。');
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['company', 'items']);
        $totals = $this->calcTotals(
            $invoice->items->map(fn ($i) => [
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
            ])->toArray(),
            $invoice->tax_rate
        );

        $pdfUrl = null;
        if ($invoice->pdf_path && Storage::disk('public')->exists($invoice->pdf_path)) {
            $pdfUrl = request()->root() . '/storage/' . $invoice->pdf_path;
        }

        return Inertia::render('Invoices/Print', [
            'invoice' => $invoice,
            'totals' => $totals,
            'pdf_url' => $pdfUrl,
            'column_settings' => $invoice->visible_columns,
        ]);
    }

    public function updateColumnSettings(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'visible_columns' => 'required|array',
            'visible_columns.*' => ['string', Rule::in(['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'])],
        ]);

        $visibleColumns = array_values(array_unique(array_intersect(
            ['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'],
            $validated['visible_columns']
        )));

        if (empty($visibleColumns)) {
            $visibleColumns = ['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'];
        }

        $invoice->update(['visible_columns' => $visibleColumns]);

        $redirect = $request->input('redirect');
        if ($redirect && is_string($redirect)) {
            return redirect($redirect)->with('success', '表示項目を保存しました。');
        }
        return redirect()->route('invoices.show', $invoice)->with('success', '表示項目を保存しました。');
    }
}
