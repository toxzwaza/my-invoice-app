<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\EstimateMemo;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class EstimateController extends Controller
{
    private function nextEstimateNo(): string
    {
        $max = Estimate::query()->max('id');
        $seq = ($max ?? 0) + 1;
        return 'E-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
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
        $query = Estimate::query()
            ->with('company:id,name')
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->company_id))
            ->when($request->q, function ($q, $v) {
                $q->where(function ($q2) use ($v) {
                    $like = '%' . $v . '%';
                    $q2->where('estimate_no', 'like', $like)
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

        $estimates = $query->paginate(15)->withQueryString();
        $companies = Company::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Estimates/Index', [
            'estimates' => $estimates,
            'companies' => $companies,
            'filters' => $request->only('q', 'status', 'company_id'),
            'statusOptions' => [
                ['value' => '', 'label' => 'すべて'],
                ['value' => Estimate::STATUS_DRAFT, 'label' => '下書き'],
                ['value' => Estimate::STATUS_SENT, 'label' => '送付済'],
            ],
        ]);
    }

    public function create()
    {
        $companies = Company::orderBy('name')->get(['id', 'name']);
        $estimate = [
            'estimate_no' => $this->nextEstimateNo(),
            'company_id' => null,
            'issue_date' => now()->format('Y-m-d'),
            'valid_until' => null,
            'title' => '',
            'message' => '',
            'note' => '',
            'tax_rate' => 10,
            'status' => Estimate::STATUS_DRAFT,
            'visible_columns' => ['no', 'name', 'description', 'quantity', 'unit', 'unit_price', 'subtotal'],
            'items' => array_map(fn () => ['name' => '', 'description' => '', 'quantity' => 1, 'unit_price' => 0, 'unit' => ''], array_fill(0, 14, null)),
        ];

        return Inertia::render('Estimates/Edit', [
            'mode' => 'create',
            'companies' => $companies,
            'estimate' => $estimate,
            'statusOptions' => [
                ['value' => Estimate::STATUS_DRAFT, 'label' => '下書き'],
                ['value' => Estimate::STATUS_SENT, 'label' => '送付済'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'estimate_no' => 'required|string|max:50|unique:estimates,estimate_no',
            'company_id' => 'required|exists:companies,id',
            'issue_date' => 'required|date',
            'valid_until' => 'nullable|date',
            'title' => 'nullable|string|max:255',
            'message' => 'nullable|string',
            'note' => 'nullable|string',
            'tax_rate' => 'required|integer|min:0|max:100',
            'status' => ['required', Rule::in([Estimate::STATUS_DRAFT, Estimate::STATUS_SENT])],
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

        $estimate = DB::transaction(function () use ($validated, $visibleColumns) {
            $estimate = Estimate::create([
                'estimate_no' => $validated['estimate_no'],
                'company_id' => $validated['company_id'],
                'issue_date' => $validated['issue_date'],
                'valid_until' => $validated['valid_until'] ?? null,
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
                EstimateItem::create([
                    'estimate_id' => $estimate->id,
                    'sort' => $sort,
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'unit_price' => (int) ($row['unit_price'] ?? 0),
                    'unit' => $row['unit'] ?? null,
                ]);
            }
            return $estimate;
        });

        if ($request->hasFile('pdf')) {
            $dir = 'estimates';
            $filename = $estimate->id . '.pdf';
            $request->file('pdf')->storeAs($dir, $filename, 'public');
            $estimate->update(['pdf_path' => $dir . '/' . $filename]);
        }

        return redirect()->route('estimates.show', $estimate)
            ->with('success', '見積を登録しました。');
    }

    public function show(Estimate $estimate)
    {
        $estimate->load(['company:id,name', 'items']);
        $estimateArray = [
            'id' => $estimate->id,
            'estimate_no' => $estimate->estimate_no,
            'company_id' => $estimate->company_id,
            'company' => $estimate->company ? ['id' => $estimate->company->id, 'name' => $estimate->company->name] : null,
            'issue_date' => $estimate->issue_date->format('Y-m-d'),
            'valid_until' => $estimate->valid_until?->format('Y-m-d'),
            'title' => $estimate->title,
            'message' => $estimate->message,
            'note' => $estimate->note,
            'tax_rate' => $estimate->tax_rate,
            'status' => $estimate->status ?? Estimate::STATUS_DRAFT,
            'pdf_path' => $estimate->pdf_path,
            'visible_columns' => $estimate->visible_columns,
            'items' => self::padItemsToFourteen($estimate->items->map(fn ($i) => [
                'name' => $i->name,
                'description' => $i->description ?? '',
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'unit' => $i->unit ?? '',
            ])->values()->all()),
        ];
        $memos = $estimate->memos()->get()->map(fn ($m) => [
            'id' => $m->id,
            'body' => $m->body,
            'created_at' => $m->created_at->format('Y-m-d H:i'),
        ])->values()->all();

        return Inertia::render('Estimates/Show', [
            'estimate' => $estimateArray,
            'memos' => $memos,
        ]);
    }

    public function storeMemo(Request $request, Estimate $estimate)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);
        EstimateMemo::create([
            'estimate_id' => $estimate->id,
            'body' => $validated['body'],
        ]);
        return redirect()->route('estimates.show', $estimate)
            ->with('success', 'メモを登録しました。');
    }

    public function updateMemo(Request $request, Estimate $estimate, EstimateMemo $memo)
    {
        abort_if($memo->estimate_id !== $estimate->id, 404);
        $validated = $request->validate(['body' => 'required|string|max:5000']);
        $memo->update(['body' => $validated['body']]);
        return redirect()->route('estimates.show', $estimate)
            ->with('success', 'メモを更新しました。');
    }

    public function destroyMemo(Estimate $estimate, EstimateMemo $memo)
    {
        abort_if($memo->estimate_id !== $estimate->id, 404);
        $memo->delete();
        return redirect()->route('estimates.show', $estimate)
            ->with('success', 'メモを削除しました。');
    }

    public function edit(Estimate $estimate)
    {
        $estimate->load(['company:id,name', 'items']);
        $companies = Company::orderBy('name')->get(['id', 'name']);
        $estimateArray = [
            'id' => $estimate->id,
            'estimate_no' => $estimate->estimate_no,
            'company_id' => $estimate->company_id,
            'issue_date' => $estimate->issue_date->format('Y-m-d'),
            'valid_until' => $estimate->valid_until?->format('Y-m-d'),
            'title' => $estimate->title,
            'message' => $estimate->message,
            'note' => $estimate->note,
            'tax_rate' => $estimate->tax_rate,
            'status' => $estimate->status ?? Estimate::STATUS_DRAFT,
            'pdf_path' => $estimate->pdf_path,
            'visible_columns' => $estimate->visible_columns,
            'items' => self::padItemsToFourteen($estimate->items->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'description' => $i->description ?? '',
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'unit' => $i->unit ?? '',
            ])->values()->all()),
        ];

        return Inertia::render('Estimates/Edit', [
            'mode' => 'edit',
            'companies' => $companies,
            'estimate' => $estimateArray,
            'statusOptions' => [
                ['value' => Estimate::STATUS_DRAFT, 'label' => '下書き'],
                ['value' => Estimate::STATUS_SENT, 'label' => '送付済'],
            ],
        ]);
    }

    public function update(Request $request, Estimate $estimate)
    {
        $validated = $request->validate([
            'estimate_no' => 'required|string|max:50|unique:estimates,estimate_no,' . $estimate->id,
            'company_id' => 'required|exists:companies,id',
            'issue_date' => 'required|date',
            'valid_until' => 'nullable|date',
            'title' => 'nullable|string|max:255',
            'message' => 'nullable|string',
            'note' => 'nullable|string',
            'tax_rate' => 'required|integer|min:0|max:100',
            'status' => ['required', Rule::in([Estimate::STATUS_DRAFT, Estimate::STATUS_SENT])],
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

        DB::transaction(function () use ($estimate, $validated, $visibleColumns) {
            $estimate->update([
                'estimate_no' => $validated['estimate_no'],
                'company_id' => $validated['company_id'],
                'issue_date' => $validated['issue_date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'title' => $validated['title'] ?? '',
                'message' => $validated['message'] ?? '',
                'note' => $validated['note'] ?? '',
                'tax_rate' => $validated['tax_rate'],
                'status' => $validated['status'],
                'visible_columns' => $visibleColumns,
            ]);
            $estimate->items()->delete();
            foreach ($validated['items'] as $sort => $row) {
                if (trim((string) ($row['name'] ?? '')) === '') {
                    continue;
                }
                EstimateItem::create([
                    'estimate_id' => $estimate->id,
                    'sort' => $sort,
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'quantity' => (int) ($row['quantity'] ?? 0),
                    'unit_price' => (int) ($row['unit_price'] ?? 0),
                    'unit' => $row['unit'] ?? null,
                ]);
            }
        });

        return redirect()->route('estimates.show', $estimate)
            ->with('success', '見積を更新しました。');
    }

    public function duplicate(Estimate $estimate)
    {
        $estimate->load('items');
        $newEstimate = DB::transaction(function () use ($estimate) {
            $newEstimate = Estimate::create([
                'estimate_no' => $this->nextEstimateNo(),
                'company_id' => $estimate->company_id,
                'issue_date' => now(),
                'valid_until' => $estimate->valid_until,
                'title' => $estimate->title,
                'message' => $estimate->message,
                'note' => $estimate->note,
                'tax_rate' => $estimate->tax_rate,
                'status' => Estimate::STATUS_DRAFT,
                'visible_columns' => $estimate->visible_columns,
            ]);
            foreach ($estimate->items as $item) {
                EstimateItem::create([
                    'estimate_id' => $newEstimate->id,
                    'sort' => $item->sort,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'unit' => $item->unit,
                ]);
            }
            return $newEstimate;
        });

        return redirect()->route('estimates.show', $newEstimate)
            ->with('success', '見積を複製しました。');
    }

    public function createInvoice(Estimate $estimate)
    {
        $estimate->load(['company', 'items']);
        $invoice = DB::transaction(function () use ($estimate) {
            $invoice = Invoice::create([
                'invoice_no' => (new InvoiceController())->nextInvoiceNo(),
                'company_id' => $estimate->company_id,
                'estimate_id' => $estimate->id,
                'issue_date' => now(),
                'due_date' => $estimate->valid_until,
                'title' => $estimate->title,
                'message' => $estimate->message,
                'note' => $estimate->note,
                'tax_rate' => $estimate->tax_rate,
                'status' => Invoice::STATUS_DRAFT,
            ]);
            foreach ($estimate->items as $sort => $item) {
                if (trim((string) $item->name) === '') {
                    continue;
                }
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'sort' => $sort,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'unit' => $item->unit,
                ]);
            }
            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)
            ->with('success', '見積書から請求書を作成しました。');
    }

    public function uploadPdf(Request $request, Estimate $estimate)
    {
        $request->validate(['pdf' => 'required|file|mimes:pdf|max:10240']);

        $dir = 'estimates';
        $filename = $estimate->id . '.pdf';
        if ($estimate->pdf_path && Storage::disk('public')->exists($estimate->pdf_path)) {
            Storage::disk('public')->delete($estimate->pdf_path);
        }
        $request->file('pdf')->storeAs($dir, $filename, 'public');
        $estimate->update(['pdf_path' => $dir . '/' . $filename]);

        return redirect()->route('estimates.show', $estimate)
            ->with('success', 'PDFをアップロードしました。');
    }

    public function print(Estimate $estimate)
    {
        $estimate->load(['company', 'items']);
        $totals = $this->calcTotals(
            $estimate->items->map(fn ($i) => [
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
            ])->toArray(),
            $estimate->tax_rate
        );

        $pdfUrl = null;
        if ($estimate->pdf_path && Storage::disk('public')->exists($estimate->pdf_path)) {
            $pdfUrl = request()->root() . '/storage/' . $estimate->pdf_path;
        }

        return Inertia::render('Estimates/Print', [
            'estimate' => $estimate,
            'totals' => $totals,
            'pdf_url' => $pdfUrl,
            'column_settings' => $estimate->visible_columns,
        ]);
    }

    public function updateColumnSettings(Request $request, Estimate $estimate)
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

        $estimate->update(['visible_columns' => $visibleColumns]);

        $redirect = $request->input('redirect');
        if ($redirect && is_string($redirect)) {
            return redirect($redirect)->with('success', '表示項目を保存しました。');
        }
        return redirect()->route('estimates.show', $estimate)->with('success', '表示項目を保存しました。');
    }
}
