/**
 * Search, sorting and paging for tables the server has already rendered.
 * Without JavaScript the complete table is still shown.
 *
 * @license GPL-2.0-or-later
 */
(() => {
  'use strict';

  const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });

  // Plain numbers and money such as "$ 1,250.00". Anything else (dates, phones) is not a number.
  const toNumber = (text) => {
    const bare = text.trim().replace(/^\$\s*/, '');
    return /^-?(\d{1,3}(,\d{3})+|\d+)(\.\d+)?$/.test(bare) ? Number(bare.replace(/,/g, '')) : null;
  };

  const compare = (a, b) => {
    const x = toNumber(a);
    const y = toNumber(b);
    return x !== null && y !== null ? x - y : collator.compare(a, b);
  };

  // Every word must appear somewhere in the row.
  const matches = (cells, term) => {
    const text = cells.join(' ').toLowerCase();
    return term.toLowerCase().split(/\s+/).every((word) => text.includes(word));
  };

  if (typeof module !== 'undefined') {
    module.exports = { toNumber, compare, matches };
  }

  if (typeof document === 'undefined') {
    return;
  }

  const make = (tag, properties = {}, children = []) => {
    const element = Object.assign(document.createElement(tag), properties);
    element.append(...children);
    return element;
  };

  const enhance = (root) => {
    const labels = JSON.parse(root.dataset.labels);
    const table = root.querySelector('table');
    const body = table.tBodies[0];
    const rows = Array.from(body.rows, (element, index) => ({
      element,
      index,
      cells: Array.from(element.cells, (cell) => cell.textContent),
    }));
    const state = { size: Number(root.dataset.pageLength), page: 0, term: '', column: null, direction: 1 };

    const lengthSelect = make('select', {}, [10, 25, 50, 100].map((n) => make('option', { value: n, textContent: n })));
    lengthSelect.value = state.size;
    const top = make('div', { className: 'querytable-bar' }, [make('label', {}, [labels.length, lengthSelect])]);
    let searchInput = null;

    if (root.dataset.search === '1') {
      searchInput = make('input', { type: 'search' });
      top.append(make('label', {}, [labels.search, searchInput]));
    }

    const info = make('div', {});
    info.setAttribute('aria-live', 'polite');
    const previous = make('button', { type: 'button', textContent: labels.previous });
    const next = make('button', { type: 'button', textContent: labels.next });
    const bottom = make('div', { className: 'querytable-bar' }, [info, make('div', { className: 'querytable-pages' }, [previous, next])]);
    const empty = make('tr', { hidden: true }, [
      make('td', { colSpan: table.tHead.rows[0].cells.length, textContent: labels.none }),
    ]);

    const render = () => {
      const ordered = state.column === null
        ? [...rows].sort((a, b) => a.index - b.index)
        : [...rows].sort((a, b) => state.direction * compare(a.cells[state.column], b.cells[state.column]) || a.index - b.index);
      const found = ordered.filter((row) => matches(row.cells, state.term));
      const pages = Math.max(1, Math.ceil(found.length / state.size));
      state.page = Math.min(state.page, pages - 1);
      const start = state.page * state.size;
      const shown = new Set(found);
      const onPage = new Set(found.slice(start, start + state.size));

      ordered.forEach((row) => {
        row.element.classList.toggle('querytable-filtered', !shown.has(row));
        row.element.classList.toggle('querytable-offpage', !onPage.has(row));
        body.append(row.element);
      });

      empty.hidden = found.length > 0;
      body.append(empty);

      const fill = (text) => text
        .replace('{start}', found.length ? start + 1 : 0)
        .replace('{end}', Math.min(start + state.size, found.length))
        .replace('{total}', found.length)
        .replace('{all}', rows.length);
      info.textContent = fill(labels.info) + (found.length < rows.length ? ' ' + fill(labels.filtered) : '');
      previous.disabled = state.page === 0;
      next.disabled = state.page >= pages - 1;
    };

    Array.from(table.tHead.rows[0].cells).forEach((header, column, headers) => {
      const button = make('button', { type: 'button', className: 'querytable-sort', textContent: header.textContent });
      header.replaceChildren(button);
      button.addEventListener('click', () => {
        state.direction = state.column === column ? -state.direction : 1;
        state.column = column;
        state.page = 0;
        headers.forEach((other) => other.removeAttribute('aria-sort'));
        header.setAttribute('aria-sort', state.direction === 1 ? 'ascending' : 'descending');
        render();
      });
    });

    lengthSelect.addEventListener('change', () => {
      state.size = Number(lengthSelect.value);
      state.page = 0;
      render();
    });
    searchInput?.addEventListener('input', () => {
      state.term = searchInput.value.trim();
      state.page = 0;
      render();
    });
    previous.addEventListener('click', () => { state.page -= 1; render(); });
    next.addEventListener('click', () => { state.page += 1; render(); });

    root.prepend(top);
    root.append(bottom);
    render();
  };

  document.querySelectorAll('.querytable').forEach(enhance);
})();
