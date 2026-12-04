/**
 * Global empty state for DHTMLX Grid (dhtmlXGridObject).
 * Shows a centered "Tidak ada data" overlay inside .objbox when rows == 0.
 */
(function (window, document) {
    'use strict';

    if (window.__dhxEmptyStatePatched || typeof window.dhtmlXGridObject !== 'function') {
        return;
    }
    window.__dhxEmptyStatePatched = true;

    function injectStyles() {
        if (document.getElementById('dhx-empty-state-style')) {
            return;
        }
        var style = document.createElement('style');
        style.id = 'dhx-empty-state-style';
        style.textContent =
            '.dhx-objbox-empty{min-height:120px !important;}' +
            '.dhx-empty-state{' +
            'position:absolute;inset:0;display:flex;flex-direction:column;' +
            'align-items:center;justify-content:center;gap:6px;padding:16px;' +
            'color:#64748b;font-size:13px;font-weight:500;text-align:center;' +
            'pointer-events:none;user-select:none;z-index:2;' +
            '}' +
            '.dhx-empty-state svg{width:32px;height:32px;color:#94a3b8;}';
        (document.head || document.documentElement).appendChild(style);
    }

    var OriginalGrid = window.dhtmlXGridObject;

    window.dhtmlXGridObject = function (id) {
        var grid = new OriginalGrid(id);
        var isLoading = false;
        var emptyTimer = null;

        function getEmptyEl() {
            if (!grid.objBox || !grid.objBox.parentNode) {
                return null;
            }
            if (grid._dhxEmptyEl && grid._dhxEmptyEl.parentNode === grid.objBox) {
                return grid._dhxEmptyEl;
            }
            injectStyles();
            if (!grid.objBox.style.position) {
                grid.objBox.style.position = 'relative';
            }
            var el = document.createElement('div');
            el.className = 'dhx-empty-state';
            el.style.display = 'none';
            el.innerHTML =
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>' +
                '<path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>' +
                '</svg>' +
                '<span>Tidak ada data</span>';
            grid.objBox.appendChild(el);
            grid._dhxEmptyEl = el;
            return el;
        }

        function hideEmpty() {
            if (grid._dhxEmptyEl) {
                grid._dhxEmptyEl.style.display = 'none';
            }
            if (grid.objBox && grid.objBox.classList) {
                grid.objBox.classList.remove('dhx-objbox-empty');
            }
        }

        function showEmpty() {
            var el = getEmptyEl();
            if (!el) {
                return;
            }
            if (grid.objBox && grid.objBox.classList) {
                grid.objBox.classList.add('dhx-objbox-empty');
            }
            el.style.display = 'flex';
        }

        function updateEmptyState() {
            if (!grid.objBox || !grid.objBox.parentNode) {
                return;
            }
            if (isLoading) {
                hideEmpty();
                return;
            }
            var count = typeof grid.getRowsNum === 'function' ? grid.getRowsNum() : 0;
            if (count === 0) {
                showEmpty();
            } else {
                hideEmpty();
            }
        }

        function scheduleUpdate() {
            clearTimeout(emptyTimer);
            emptyTimer = setTimeout(updateEmptyState, 0);
        }

        var origInit = grid.init;
        if (typeof origInit === 'function') {
            grid.init = function () {
                var res = origInit.apply(this, arguments);
                if (typeof grid.attachEvent === 'function' && !grid._dhxEmptyEventsBound) {
                    grid._dhxEmptyEventsBound = true;
                    grid.attachEvent('onXLS', function () {
                        isLoading = true;
                        clearTimeout(emptyTimer);
                        hideEmpty();
                    });
                    grid.attachEvent('onXLE', function () {
                        isLoading = false;
                        updateEmptyState();
                    });
                    grid.attachEvent('onLoadError', function () {
                        isLoading = false;
                        updateEmptyState();
                    });
                    grid.attachEvent('onFilterEnd', updateEmptyState);
                    grid.attachEvent('onRowAdded', updateEmptyState);
                    grid.attachEvent('onAfterRowDeleted', updateEmptyState);
                    grid.attachEvent('onPageChanged', updateEmptyState);
                    grid.attachEvent('onClearAll', function () {
                        if (!isLoading) {
                            scheduleUpdate();
                        }
                    });
                }
                scheduleUpdate();
                return res;
            };
        }

        var origLoad = grid.load;
        if (typeof origLoad === 'function') {
            grid.load = function () {
                isLoading = true;
                clearTimeout(emptyTimer);
                hideEmpty();
                return origLoad.apply(this, arguments);
            };
        }

        var origParse = grid.parse;
        if (typeof origParse === 'function') {
            grid.parse = function () {
                var res = origParse.apply(this, arguments);
                isLoading = false;
                updateEmptyState();
                return res;
            };
        }

        var origClearAll = grid.clearAll;
        if (typeof origClearAll === 'function') {
            grid.clearAll = function () {
                var res = origClearAll.apply(this, arguments);
                if (!isLoading) {
                    scheduleUpdate();
                }
                return res;
            };
        }

        return grid;
    };

    window.dhtmlXGridObject.prototype = OriginalGrid.prototype;
    for (var key in OriginalGrid) {
        if (Object.prototype.hasOwnProperty.call(OriginalGrid, key)) {
            window.dhtmlXGridObject[key] = OriginalGrid[key];
        }
    }
})(window, document);
