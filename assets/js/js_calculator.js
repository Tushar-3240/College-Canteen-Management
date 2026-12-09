/**
 * SYLLABUS — Experiment 1: JavaScript calculator (no eval()).
 */
(function () {
    const exprEl = document.getElementById('calcExpr');
    const outEl = document.getElementById('calcOut');
    let expr = '';

    /** Split "12+3.5*2" into [12, '+', 3.5, '*', 2] */
    function tokenize(text) {
        const tokens = text.match(/(\d+\.?\d*|\.\d+|[+\-*/%])/g) || [];
        return tokens.map(t => (/[+\-*/%]/.test(t) ? t : parseFloat(t)));
    }

    /** Two passes: first × ÷ %, then + − */
    function calculate(text) {
        let t = tokenize(text);
        if (typeof t[t.length - 1] !== 'number') t.pop();          // ignore a trailing operator
        if (!t.length) return 0;
        if (t[0] === '-') t = [0].concat(t);                        // leading minus

        const first = [t[0]];
        for (let i = 1; i < t.length; i += 2) {
            const op = t[i], n = t[i + 1];
            if (op === '*' || op === '/' || op === '%') {
                const a = first.pop();
                if ((op === '/' || op === '%') && n === 0) throw new Error('Cannot divide by zero');
                first.push(op === '*' ? a * n : op === '/' ? a / n : a % n);
            } else {
                first.push(op, n);
            }
        }
        let result = first[0];
        for (let i = 1; i < first.length; i += 2) {
            result = first[i] === '+' ? result + first[i + 1] : result - first[i + 1];
        }
        return Math.round(result * 1e10) / 1e10;                    // hide floating-point noise
    }

    function show() {
        exprEl.textContent = expr.replace(/\*/g, '×').replace(/\//g, '÷');
        try { outEl.textContent = expr ? calculate(expr) : 0; } catch (e) { outEl.textContent = e.message; }
    }

    function press(k) {
        const last = expr.slice(-1);
        if (k === 'C') expr = '';
        else if (k === '⌫') expr = expr.slice(0, -1);
        else if (k === '=') {
            try { expr = String(calculate(expr)); } catch (e) { outEl.textContent = e.message; return; }
        } else if (/[+\-*/%]/.test(k)) {
            if (!expr && k !== '-') return;                          // can't start with × ÷ % +
            expr = /[+\-*/%]/.test(last) ? expr.slice(0, -1) + k : expr + k;
        } else if (k === '.') {
            const lastNumber = expr.split(/[+\-*/%]/).pop();
            if (!lastNumber.includes('.')) expr += lastNumber === '' ? '0.' : '.';
        } else {
            if (expr.length < 40) expr += k;
        }
        show();
    }

    document.querySelectorAll('[data-k]').forEach(b => b.addEventListener('click', () => press(b.dataset.k)));
    document.addEventListener('keydown', e => {
        const map = { Enter: '=', '=': '=', Backspace: '⌫', Escape: 'C', x: '*' };
        const k = map[e.key] || e.key;
        if (/^[0-9.+\-*/%=C⌫]$/.test(k)) { e.preventDefault(); press(k); }
    });
})();
