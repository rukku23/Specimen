export const WORK_TYPES = ['Bug', 'Task', 'Feature', 'Story'];
export const WORK_PRIORITIES = ['Critical', 'High', 'Medium', 'Low'];

export const STANDARD_STATUSES = [
    { key: 'todo', label: 'To Do', accent: '#565C73' },
    { key: 'in_progress', label: 'In Progress', accent: '#2B579A' },
    { key: 'in_review', label: 'In Review', accent: '#5B4BB7' },
    { key: 'done', label: 'Done', accent: '#0F6B63' },
];

export const STATUS_LABELS = {
    todo: 'To Do',
    in_progress: 'In Progress',
    in_review: 'In Review',
    done: 'Done',
};

export const TYPE_META = {
    Bug: { label: 'Bug', color: '#A8323F', bg: '#FBE8E5', chart: '#D96C5F', symbol: '●' },
    Task: { label: 'Task', color: '#2B579A', bg: '#E6EEFA', chart: '#3D6FBF', symbol: '✓' },
    Feature: { label: 'Feature', color: '#5B4BB7', bg: '#EEEBFA', chart: '#5B4BB7', symbol: '★' },
    Story: { label: 'Story', color: '#0F6B63', bg: '#E0F1ED', chart: '#0F766E', symbol: '▮' },
    Epic: { label: 'Epic', color: '#5B4BB7', bg: '#EEEBFA', chart: '#5B4BB7', symbol: '◆' },
    Subtask: { label: 'Subtask', color: '#565C73', bg: '#F2EDE3', chart: '#565C73', symbol: '↳' },
};

export const PRIORITY_META = {
    Critical: { label: 'Critical', color: '#FFFFFF', bg: '#A8323F', chart: '#A8323F', arrow: '▲▲' },
    Highest: { label: 'Critical', color: '#FFFFFF', bg: '#A8323F', chart: '#A8323F', arrow: '▲▲' },
    High: { label: 'High', color: '#A8323F', bg: '#FBE8E5', chart: '#D96C5F', arrow: '▲' },
    Medium: { label: 'Medium', color: '#7F4D00', bg: '#FCF0D4', chart: '#C4851C', arrow: '=' },
    Low: { label: 'Low', color: '#2B579A', bg: '#E6EEFA', chart: '#3D6FBF', arrow: '▼' },
    Lowest: { label: 'Low', color: '#2B579A', bg: '#E6EEFA', chart: '#3D6FBF', arrow: '▼' },
};

export function escapeCsvCell(value) {
    const str = String(value ?? '');
    const neutralized = /^[=+\-@\t\r]/.test(str) ? `'${str}` : str;
    return `"${neutralized.replace(/"/g, '""')}"`;
}

export function downloadCsv(filename, headers, rows) {
    const lines = [
        headers.map(escapeCsvCell).join(','),
        ...rows.map((row) => row.map(escapeCsvCell).join(',')),
    ];
    const blob = new Blob([lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

export function formatRelativeTime(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return '';
    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) return 'just now';
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `${diffMin} minute${diffMin === 1 ? '' : 's'} ago`;
    const diffHr = Math.floor(diffMin / 60);
    if (diffHr < 24) return `${diffHr} hour${diffHr === 1 ? '' : 's'} ago`;
    const diffDays = Math.floor(diffHr / 24);
    if (diffDays < 7) return `${diffDays} day${diffDays === 1 ? '' : 's'} ago`;
    return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
}

export function formatShortDate(iso) {
    if (!iso) return '—';
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return iso;
    return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
}

export function isOverdue(dueDate, isDone) {
    if (!dueDate || isDone) return false;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const due = new Date(`${dueDate}T00:00:00`);
    return due < today;
}
