(function () {
    'use strict';

    var dataElement = document.getElementById('miu-localization-data');
    var data = dataElement ? JSON.parse(dataElement.textContent) : {locale: 'vi', messages: {}};
    var messages = data.messages || {};
    var normalized = Object.create(null);
    var patterns = [];
    var skip = 'script,style,textarea,input,code,pre,[translate="no"],.notranslate,.cmt-content,.cmt-name,.chat-turn--user,.us-name,.us-email,.nav-user-chip,.public-agency-tour__review,#confirmName,#confirmAddress,#confirmEmail,#confirmPhone,#confirmNote';

    function normalize(value) { return value.replace(/\s+/g, ' ').trim(); }
    function escapeRegex(value) { return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }

    Object.keys(messages).forEach(function (key) {
        var clean = normalize(key);
        normalized[clean] = messages[key];
        var names = [];
        var expression = '';
        var offset = 0;
        clean.replace(/:value\d+/g, function (name, position) {
            expression += escapeRegex(clean.slice(offset, position)) + '(.+?)';
            names.push(name);
            offset = position + name.length;
            return name;
        });
        if (names.length) {
            expression += escapeRegex(clean.slice(offset));
            patterns.push({regex: new RegExp('^' + expression + '$'), names: names, translation: messages[key], weight: clean.length});
        }
    });
    patterns.sort(function (a, b) { return b.weight - a.weight; });

    window.miuLocale = {vi: 'vi-VN', en: 'en-GB', ko: 'ko-KR', ja: 'ja-JP'}[data.locale] || 'vi-VN';
    window.miuT = function (value, replacements) {
        if (typeof value !== 'string') return value;
        var clean = normalize(value);
        var translated = Object.prototype.hasOwnProperty.call(messages, value) ? messages[value] : normalized[clean];
        if (translated === undefined && data.locale !== 'vi' && /[À-ỹ]/.test(clean)) {
            patterns.some(function (pattern) {
                var match = clean.match(pattern.regex);
                if (!match) return false;
                translated = pattern.translation;
                pattern.names.forEach(function (name, index) { translated = translated.split(name).join(match[index + 1]); });
                return true;
            });
        }
        if (translated === undefined) translated = value;
        else if (!Object.prototype.hasOwnProperty.call(messages, value)) translated = value.match(/^\s*/)[0] + translated + value.match(/\s*$/)[0];
        Object.keys(replacements || {}).sort(function (a, b) { return b.length - a.length; }).forEach(function (name) {
            translated = translated.split(':' + name).join(String(replacements[name]));
        });
        return translated;
    };

    function localizeElement(element) {
        if (element.matches(skip) || element.closest(skip)) return;
        ['placeholder', 'title', 'aria-label', 'alt', 'data-chat-prompt'].forEach(function (attribute) {
            if (!element.hasAttribute(attribute)) return;
            var original = element.getAttribute(attribute);
            var translated = window.miuT(original);
            if (translated !== original) element.setAttribute(attribute, translated);
        });
    }

    function localize(root) {
        if (data.locale === 'vi' || !root) return;
        if (root.nodeType === Node.TEXT_NODE) {
            if (!root.parentElement || root.parentElement.closest(skip)) return;
            var translated = window.miuT(root.nodeValue);
            if (translated !== root.nodeValue) root.nodeValue = translated;
            return;
        }
        if (root.nodeType !== Node.ELEMENT_NODE) return;
        if (root.matches(skip) || root.closest(skip)) return;
        localizeElement(root);
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT);
        while (walker.nextNode()) {
            var node = walker.currentNode;
            if (node.nodeType === Node.ELEMENT_NODE) localizeElement(node);
            else if (node.parentElement && !node.parentElement.closest(skip)) {
                var text = window.miuT(node.nodeValue);
                if (text !== node.nodeValue) node.nodeValue = text;
            }
        }
    }

    window.miuLocalize = localize;
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && window.jQuery.fn.datepicker && window.Intl) {
            var dates = window.jQuery.fn.datepicker.dates;
            var months = Array.from({length: 12}, function (_, month) { return new Date(2024, month, 1); });
            var days = Array.from({length: 7}, function (_, day) { return new Date(2024, 0, 7 + day); });
            function labels(values, unit, style) {
                var options = {}; options[unit] = style;
                return values.map(function (date) { return new Intl.DateTimeFormat(window.miuLocale, options).format(date); });
            }
            dates[data.locale] = {
                days: labels(days, 'weekday', 'long'), daysShort: labels(days, 'weekday', 'short'), daysMin: labels(days, 'weekday', 'narrow'),
                months: labels(months, 'month', 'long'), monthsShort: labels(months, 'month', 'short'),
                today: {vi: 'Hôm nay', en: 'Today', ko: '오늘', ja: '今日'}[data.locale],
                clear: {vi: 'Xóa', en: 'Clear', ko: '초기화', ja: 'クリア'}[data.locale],
                titleFormat: 'MM yyyy', weekStart: data.locale === 'vi' ? 1 : 0,
            };
            window.jQuery.fn.datepicker.defaults.language = data.locale;
        }
        localize(document.body);
        if (data.locale === 'vi') return;
        new MutationObserver(function (records) {
            records.forEach(function (record) {
                if (record.type === 'characterData') localize(record.target);
                else if (record.type === 'attributes') localizeElement(record.target);
                else record.addedNodes.forEach(localize);
            });
        }).observe(document.body, {subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['title', 'alt', 'placeholder', 'aria-label']});
    });
}());
