/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
(function () {
  'use strict';

  var config = window.moovaOrders;
  var texts = config.texts;
  var busy = false;

  function call(action, idOrder, extra) {
    var data = new FormData();
    data.append('id_order', idOrder);
    Object.keys(extra).forEach(function (key) { data.append(key, extra[key]); });
    return fetch(config.url + '&action=' + action, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) { return response.json(); }).catch(function () {
      return { ok: false, message: texts.network };
    }).then(function (answer) {
      answer.reference = answer.reference || '#' + idOrder;
      return answer;
    });
  }

  function updateCell(idOrder, html) {
    var cell = document.querySelector('[data-moova-cell="' + idOrder + '"]');
    if (cell && html) {
      cell.outerHTML = html;
    }
  }

  function line(className, title, text, url) {
    var row = document.createElement('div');
    var content = document.createElement('span');
    var strong = document.createElement('strong');
    row.className = className;
    strong.textContent = title ? title + ' ' : '';
    content.appendChild(strong);
    content.appendChild(document.createTextNode(text));
    row.appendChild(content);
    if (url) {
      var link = document.createElement('a');
      link.href = url;
      link.textContent = texts.fix;
      row.appendChild(link);
    }
    return row;
  }

  function resultBox() {
    var box = document.querySelector('[data-moova-result]');
    if (!box) {
      var grid = document.querySelector('#order_grid_panel') || document.querySelector('.js-grid-panel');
      box = document.createElement('div');
      box.className = 'moova moova-result';
      box.setAttribute('role', 'status');
      box.setAttribute('data-moova-result', '');
      grid.parentNode.insertBefore(box, grid);
    }
    box.textContent = '';
    return box;
  }

  function join(names) {
    return names.length > 1 ? names.slice(0, -1).join(', ') + ' ' + texts.and.trim() + ' ' + names[names.length - 1] : names[0];
  }

  function title(key, manyKey, number) {
    return texts[number === 1 ? key : manyKey].replace('%d', number);
  }

  function showResults(action, answers) {
    var box = resultBox();
    var good = answers.filter(function (answer) { return answer.ok; });
    var bad = answers.filter(function (answer) { return !answer.ok; });
    if (good.length) {
      var references = good.map(function (answer) { return answer.reference; });
      box.appendChild(line('is-ok', title(action + 'One', action + 'Many', good.length), join(references) + '.'));
    }
    bad.forEach(function (answer, index) {
      var heading = index === 0 ? title(action + 'Failed', action + 'FailedMany', bad.length) : '';
      box.appendChild(line('is-error', heading, answer.reference + ': ' + answer.message, answer.order_url));
    });
    box.scrollIntoView({ block: 'center' });
  }

  function runBulk(action) {
    var checked = document.querySelectorAll('.js-bulk-action-checkbox:checked');
    var ids = Array.from(checked).map(function (input) { return input.value; });
    var answers = [];
    var chain = Promise.resolve();
    // One at a time: a long selection never hits PHP's time limit nor floods the API.
    ids.forEach(function (id, index) {
      chain = chain.then(function () {
        var progress = texts.working.replace('%1', index + 1).replace('%2', ids.length);
        resultBox().appendChild(line('', progress, ''));
        return call(action, id, { bulk: 1 });
      }).then(function (answer) {
        answers.push(answer);
        updateCell(id, answer.cell);
      });
    });
    return chain.then(function () {
      if (answers.length) {
        showResults(action, answers);
      }
    });
  }

  function runRow(button) {
    var cell = button.closest('[data-moova-cell]');
    var id = cell.dataset.moovaCell;
    cell.setAttribute('aria-busy', 'true');
    return call(button.dataset.moovaRow, id, { type: button.dataset.type }).then(function (answer) {
      cell.removeAttribute('aria-busy');
      updateCell(id, answer.cell);
      showResults(button.dataset.moovaRow, [answer]);
    });
  }

  function runBox(button) {
    var box = button.closest('[data-moova-box]');
    var service = box.querySelector('[data-service]');
    var action = button.dataset.moovaAction;
    box.setAttribute('aria-busy', 'true');
    return call(action, box.dataset.idOrder, service ? { type: service.value } : {}).then(function (answer) {
      box.removeAttribute('aria-busy');
      if (answer.box) {
        box.innerHTML = answer.box;
      }
      // A failed creation already paints its own reason.
      if (!answer.ok && !box.querySelector('[data-create-error]')) {
        var error = box.querySelector('[data-box-error]');
        error.querySelector('span').textContent = answer.message;
        error.hidden = false;
      }
    });
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-moova-action], [data-moova-row], [data-moova-bulk]');
    if (!button) {
      return;
    }
    event.preventDefault();
    if (busy) {
      return;
    }
    busy = true;
    var job;
    if (button.dataset.moovaBulk) {
      job = runBulk(button.dataset.moovaBulk);
    } else if (button.dataset.moovaRow) {
      job = runRow(button);
    } else {
      job = runBox(button);
    }
    job.then(function () { busy = false; }, function () { busy = false; });
  });
}());
