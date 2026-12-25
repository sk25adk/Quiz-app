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

    function renderMediaHtml(q) {
        var html = '';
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
                    '<img src="' + esc(q.media_url) + '" alt="Question illustration" loading="lazy">' +
                '</div>'
            );
        } else if (q.media_type === 'video' && q.media_url) {
            html += (
                '<div class="q-media-wrap">' +
                    '<video src="' + esc(q.media_url) + '" controls preload="metadata"></video>' +
                '</div>'
            );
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
