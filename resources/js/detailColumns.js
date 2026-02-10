/**
 * 詳細画面・印刷の明細テーブルで表示するカラム定義。
 * 品名を項目名として、書類毎にチェックボックスで表示/非表示を設定可能（DB保存）。
 */
export const DETAIL_COLUMNS = [
    { key: 'no', label: 'No', align: 'center', width: 'w-8' },
    { key: 'name', label: '品名', align: 'left' },
    { key: 'description', label: '説明', align: 'left' },
    { key: 'quantity', label: '数量', align: 'right', width: 'w-20' },
    { key: 'unit', label: '単位', align: 'left', width: 'w-16' },
    { key: 'unit_price', label: '単価(円)', align: 'right', width: 'w-28' },
    { key: 'subtotal', label: '小計', align: 'right', width: 'w-24' },
];

/** バックエンドの表示カラム配列から { key: true/false } のオブジェクトを生成。未設定・空の場合は全カラム表示 */
export function buildVisibleFromSettings(settingsArray) {
    const keys = Array.isArray(settingsArray) && settingsArray.length > 0
        ? settingsArray
        : DETAIL_COLUMNS.map(c => c.key);
    return Object.fromEntries(
        DETAIL_COLUMNS.map(c => [c.key, keys.includes(c.key)])
    );
}

/** 表示カラムのkey配列を取得（印刷・API送信用） */
export function getVisibleKeys(visibility) {
    return DETAIL_COLUMNS.filter(c => visibility[c.key]).map(c => c.key);
}

/** 表示設定に基づいて表示するカラム定義のリストを返す */
export function visibleColumnsList(visibilityOrArray) {
    const keys = Array.isArray(visibilityOrArray)
        ? visibilityOrArray
        : getVisibleKeys(visibilityOrArray);
    return DETAIL_COLUMNS.filter(c => keys.includes(c.key));
}
