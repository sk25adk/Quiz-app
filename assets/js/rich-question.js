/**
 * QuizRich — Shared syntax highlighter, media block renderer,
 * and rich question input helper (MCQ, Multi-Select, True/False, Short Answer).
 */
(function () {
    function esc(str) {
        return QuizAPI.escapeHtml(str);
    }

    function highlightCode(code, lang) {
        var safe = esc(code || '');
        var l = String(lang || '').toLowerCase();

        // Protect strings & comments using placeholder tokens
        var tokens = [];
        function stash(html) {
            var idx = tokens.length;
            tokens.push(html);
            return '\u0000' + idx + '\u0000';
        }

        if (l === 'html') {
            safe = safe.replace(/(&lt;!--[\s\S]*?--&gt;)/g, function (m) {
                return stash('<span class="tok-comment">' + m + '</span>');
            });
            safe = safe.replace(/(&lt;\/?[a-zA-Z0-9-]+)([\s\S]*?)(\/?&gt;)/g, function (_, open, attrs, close) {
                var a = attrs.replace(/([a-zA-Z-:]+)(=)(&quot;[^&]*&quot;|&#39;[^&]*&#39;)/g,
                    '<span class="tok-attr">$1</span>$2<span class="tok-string">$3</span>');
                return '<span class="tok-tag">' + open + '</span>' + a + '<span class="tok-tag">' + close + '</span>';
            });
        } else if (l === 'css') {
            safe = safe.replace(/(\/\*[\s\S]*?\*\/)/g, function (m) {
                return stash('<span class="tok-comment">' + m + '</span>');
            });
            safe = safe.replace(/(&quot;[^&]*&quot;|&#39;[^&]*&#39;)/g, function (m) {
                return stash('<span class="tok-string">' + m + '</span>');
            });
            safe = safe.replace(/([a-zA-Z-]+)(\s*:)/g, '<span class="tok-prop">$1</span>$2');
            safe = safe.replace(/(#[0-9a-fA-F]{3,8}\b|\b\d+(?:\.\d+)?(?:px|rem|em|%|vh|vw|s|ms)?\b)/g,
                '<span class="tok-number">$1</span>');
        } else if (l === 'sql') {
            safe = safe.replace(/(--[^\n]*|\/\*[\s\S]*?\*\/)/g, function (m) {
                return stash('<span class="tok-comment">' + m + '</span>');
            });
            safe = safe.replace(/(&quot;[^&]*&quot;|&#39;[^&]*&#39;)/g, function (m) {
                return stash('<span class="tok-string">' + m + '</span>');
            });
            safe = safe.replace(/\b(SELECT|FROM|WHERE|INSERT|INTO|VALUES|UPDATE|SET|DELETE|CREATE|TABLE|ALTER|DROP|JOIN|INNER|LEFT|RIGHT|ON|AS|AND|OR|NOT|NULL|PRIMARY|KEY|FOREIGN|REFERENCES|GROUP|BY|ORDER|DESC|ASC|LIMIT|HAVING|COUNT|SUM|AVG|MAX|MIN|DISTINCT|EXPLAIN|IN|EXISTS|DEFAULT|UNIQUE|INDEX)\b/gi,
                '<span class="tok-keyword">$1</span>');
            safe = safe.replace(/\b(\d+(?:\.\d+)?)\b/g, '<span class="tok-number">$1</span>');
        } else {
            // JavaScript / PHP default
            safe = safe.replace(/(\/\/[^\n]*|\/\*[\s\S]*?\*\/|#[^\n]*)/g, function (m) {
                return stash('<span class="tok-comment">' + m + '</span>');
            });
            safe = safe.replace(/(&quot;(?:\\.|[^&])*?&quot;|&#39;(?:\\.|[^&])*?&#39;|`[^`]*`)/g, function (m) {
                return stash('<span class="tok-string">' + m + '</span>');
            });
            safe = safe.replace(/\b(function|return|const|let|var|if|else|for|while|switch|case|break|new|class|extends|async|await|try|catch|finally|throw|true|false|null|undefined|typeof|echo|require|require_once|include|array|foreach|as|public|private|protected|static|use|namespace)\b/g,
                '<span class="tok-keyword">$1</span>');
            safe = safe.replace(/(\$[a-zA-Z_][a-zA-Z0-9_]*)/g, '<span class="tok-var">$1</span>');
            safe = safe.replace(/\b(\d+(?:\.\d+)?)\b/g, '<span class="tok-number">$1</span>');
        }

        safe = safe.replace(/\u0000(\d+)\u0000/g, function (_, idx) {
            return tokens[parseInt(idx, 10)] || '';
        });

        return safe;
    }

    function mediaFallback(url, alt, kind) {
        return '<a class="q-media-link" href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">Open ' + esc(kind) + ' ↗</a>' +
            (alt ? '<div class="q-media-alt">' + esc(alt) + '</div>' : '');
    }

    function readLatexGroup(s, start) {
        var depth = 0;
        for (var i = start; i < s.length; i++) {
            if (s[i] === '{') depth++;
            else if (s[i] === '}') {
                depth--;
                if (depth === 0) return { content: s.slice(start + 1, i), next: i + 1 };
            }
        }
        return { content: s.slice(start + 1), next: s.length };
    }

    function skipLatexSpace(s, i) {
        while (i < s.length && /\s/.test(s[i])) i++;
        return i;
    }

    var LATEX_SYMBOLS = {
        times: '×', cdot: '·', div: '÷', pm: '±', mp: '∓',
        le: '≤', leq: '≤', ge: '≥', geq: '≥', ne: '≠', neq: '≠',
        approx: '≈', infty: '∞', rightarrow: '→', leftarrow: '←',
        Rightarrow: '⇒', Leftarrow: '⇐'
    };

    var LATEX_GREEK = {
        alpha: 'α', beta: 'β', gamma: 'γ', delta: 'δ', epsilon: 'ε', zeta: 'ζ',
        eta: 'η', theta: 'θ', iota: 'ι', kappa: 'κ', lambda: 'λ', mu: 'μ',
        nu: 'ν', xi: 'ξ', omicron: 'ο', rho: 'ρ', sigma: 'σ', tau: 'τ',
        upsilon: 'υ', phi: 'φ', chi: 'χ', psi: 'ψ', omega: 'ω',
        Alpha: 'Α', Beta: 'Β', Gamma: 'Γ', Delta: 'Δ', Epsilon: 'Ε', Theta: 'Θ',
        Lambda: 'Λ', Xi: 'Ξ', Pi: 'Π', Sigma: 'Σ', Upsilon: 'Υ', Phi: 'Φ',
        Psi: 'Ψ', Omega: 'Ω'
    };

    function latexToHtml(latex) {
        var src = String(latex || '');
        var BS = 92;
        function conv(str) {
            var out = '';
            var i = 0;
            while (i < str.length) {
                if (str.charCodeAt(i) === BS) {
                    var j = i + 1;
                    while (j < str.length && ((str[j] >= 'A' && str[j] <= 'Z') || (str[j] >= 'a' && str[j] <= 'z'))) j++;
                    var name = str.slice(i + 1, j);
                    if (name === 'frac' || name === 'sqrt') {
                        var p = skipLatexSpace(str, j);
                        if (str[p] === '{') {
                            var g1 = readLatexGroup(str, p);
                            var p2 = skipLatexSpace(str, g1.next);
                            if (name === 'frac' && str[p2] === '{') {
                                var g2 = readLatexGroup(str, p2);
                                out += '<span class="frac"><span class="frac-num">' + conv(g1.content) + '</span><span class="frac-den">' + conv(g2.content) + '</span></span>';
                                i = g2.next;
                                continue;
                            }
                            if (name === 'sqrt') {
                                out += '<span class="sqrt">√' + conv(g1.content) + '</span>';
                                i = g1.next;
                                continue;
                            }
                        }
                    }
                    if (name === 'text' && str[j] === '{') {
                        var g = readLatexGroup(str, j);
                        out += '<span class="math-text">' + conv(g.content) + '</span>';
                        i = g.next;
                        continue;
                    }
                    if (name) {
                        var sym = Object.prototype.hasOwnProperty.call(LATEX_SYMBOLS, name) ? LATEX_SYMBOLS[name] : null;
                        if (!sym) sym = Object.prototype.hasOwnProperty.call(LATEX_GREEK, name) ? LATEX_GREEK[name] : null;
                        out += sym ? sym : esc(String.fromCharCode(BS) + name);
                        i = j;
                        continue;
                    }
                    var special = str[i + 1] || '';
                    if (['{', '}', '_', '%', '#', '\\'].indexOf(special) !== -1) {
                        out += special === '\\' ? String.fromCharCode(BS) : special;
                        i += 2;
                        continue;
                    }
                }
                if (str[i] === '^' || str[i] === '_') {
                    var isSup = str[i] === '^';
                    var p = i + 1;
                    if (str[p] === '{') {
                        var g = readLatexGroup(str, p);
                        out += isSup ? '<sup>' + conv(g.content) + '</sup>' : '<sub>' + conv(g.content) + '</sub>';
                        i = g.next;
                        continue;
                    }
                    if (p < str.length) {
                        out += isSup ? '<sup>' + conv(str[p]) + '</sup>' : '<sub>' + conv(str[p]) + '</sub>';
                        i = p + 1;
                        continue;
                    }
                }
                out += esc(str[i]);
                i++;
            }
            return out;
        }
        return conv(src);
    }

    function renderMathHtml(latex, alt) {
        var label = alt || 'Mathematical expression';
        try {
            var html = latexToHtml(latex);
            if (html.indexOf(String.fromCharCode(92)) !== -1) {
                return '<div class="math-fallback"><span class="table-sub">Math (LaTeX):</span> <code>' + esc(latex) + '</code></div>';
            }
            return '<div class="math-block" role="math" aria-label="' + esc(label) + '">' + html + '</div>';
        } catch (e) {
            return '<div class="math-fallback"><span class="table-sub">Math (LaTeX):</span> <code>' + esc(latex) + '</code></div>';
        }
    }

    function renderMediaHtml(q) {
        var html = '';
        var alt = q.media_alt || 'Question media';
        if (q.code_snippet) {
            var lang = q.code_language || 'code';
            html += (
                '<div class="code-block-wrap">' +
                    '<div class="code-block-head">' +
                        '<span class="code-lang">' + esc(lang.toUpperCase()) + '</span>' +
                    '</div>' +
                    '<pre class="code-block"><code>' + highlightCode(q.code_snippet, lang) + '</code></pre>' +
                '</div>'
            );
        }
        if (q.media_type === 'image' && q.media_url) {
            html += (
                '<div class="q-media-wrap">' +
                    '<a href="' + esc(q.media_url) + '" target="_blank" rel="noopener noreferrer">' +
                        '<img src="' + esc(q.media_url) + '" alt="' + esc(alt) + '" loading="lazy">' +
                    '</a>' +
                    mediaFallback(q.media_url, alt, 'image') +
                '</div>'
            );
        } else if (q.media_type === 'video' && q.media_url) {
            html += (
                '<div class="q-media-wrap">' +
                    '<video src="' + esc(q.media_url) + '" controls preload="metadata">' +
                        'Your browser does not support video. ' +
                        '<a href="' + esc(q.media_url) + '" target="_blank" rel="noopener noreferrer">Download the video</a>' +
                    '</video>' +
                    mediaFallback(q.media_url, alt, 'video') +
                '</div>'
            );
        } else if (q.media_type === 'audio' && q.media_url) {
            html += (
                '<div class="q-media-wrap">' +
                    '<audio controls preload="metadata" src="' + esc(q.media_url) + '">' +
                        'Your browser does not support audio. ' +
                        '<a href="' + esc(q.media_url) + '" target="_blank" rel="noopener noreferrer">Download the audio</a>' +
                    '</audio>' +
                    mediaFallback(q.media_url, alt, 'audio') +
                '</div>'
            );
        }
        if (q.math_latex) {
            html += renderMathHtml(q.math_latex, alt);
        }
        return html;
    }

    function typeLabel(qType) {
        if (qType === 'multi') return 'Multi-Select';
        if (qType === 'true_false') return 'True / False';
        if (qType === 'short_answer') return 'Short Answer';
        return 'Single Choice';
    }

    function formatAnswerDisplay(item, value) {
        if (!value) return 'No answer';
        var qType = item.question_type || 'mcq';
        if (qType === 'multi') {
            return String(value).split(',').map(function (k) {
                var key = k.trim();
                return key + (item.options && item.options[key] ? '. ' + item.options[key] : '');
            }).join(' | ');
        }
        if (qType === 'true_false') {
            return String(value) === 'TRUE' ? 'True' : 'False';
        }
        if (qType === 'short_answer') {
            return String(value);
        }
        return value + (item.options && item.options[value] ? '. ' + item.options[value] : '');
    }

    window.QuizRich = {
        highlightCode: highlightCode,
        renderMediaHtml: renderMediaHtml,
        typeLabel: typeLabel,
        formatAnswerDisplay: formatAnswerDisplay,
    };
})();
