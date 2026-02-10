function parseDate(dateStr) {
    if (!dateStr) return null;
    let d;
    if (typeof dateStr === 'string') {
        d = dateStr.includes('T') ? new Date(dateStr) : new Date(dateStr.replace(/-/g, '/'));
    } else {
        d = dateStr;
    }
    return isNaN(d.getTime()) ? null : d;
}

/**
 * 日付を yyyy年mm月dd日 形式に変換する
 * ISO形式 (2026-03-24T15:00:00.000000Z) や YYYY-MM-DD 形式に対応
 */
export function formatDate(dateStr) {
    const d = parseDate(dateStr);
    if (!d) return '';
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}年${m}月${day}日`;
}

/**
 * 日付を input[type="date"] 用の YYYY-MM-DD 形式に変換する
 */
export function toDateInputValue(dateStr) {
    const d = parseDate(dateStr);
    if (!d) return '';
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}
