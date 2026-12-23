/**
 * @author    Moova.io <help@moova.io>
 * @copyright 2021-2026 Moova
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
(function () {
  'use strict';

  function start() {
    document.querySelectorAll('.moova').forEach(function (element) { element.classList.add('is-ready'); });
    document.querySelectorAll('.moova-field-error[id]').forEach(function (error) {
      var field = error.closest('.moova-field, .moova-row__body');
      var input = field && field.querySelector('input[type=text], input[type=email], input[type=tel], select');
      if (input) {
        input.classList.add('has-error');
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', error.id);
      }
    });
    var root = document.querySelector('[data-moova-setup]');
    if (root) {
      setup(root);
    }
  }

  function setup(root) {
    var $ = function (selector, scope) { return (scope || root).querySelector(selector); };
    var $$ = function (selector, scope) { return Array.from((scope || root).querySelectorAll(selector)); };
    var form = $('[data-moova-form]');

    function post(action, data) {
      return fetch(root.dataset.ajax + '&action=' + action, {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (response) { return response.json(); });
    }

    /* Unsaved changes */
    var dialog = $('[data-dialog]');
    var leaving = false;
    var ignored = ['preview_zone', 'moova_goto', 'suggestion'];

    function snapshot() {
      return Array.from(new FormData(form).entries())
        .filter(function (entry) { return ignored.indexOf(entry[0]) < 0; })
        .map(function (entry) { return entry.join('='); })
        .join('&');
    }

    var initial = snapshot();

    function isDirty() {
      return !!dialog && (root.dataset.dirty === '1' || snapshot() !== initial);
    }

    function refreshDirty() {
      if (!dialog) {
        return;
      }
      var dirty = isDirty();
      $('[data-unsaved]').hidden = !dirty;
      if (dirty) {
        $('[data-saved]').hidden = true;
      }
    }

    function changed() {
      form.dispatchEvent(new CustomEvent('moova:change'));
      refreshDirty();
    }

    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    window.addEventListener('beforeunload', function (event) {
      if (!leaving && isDirty()) {
        event.preventDefault();
        event.returnValue = '';
      }
    });

    if (dialog) {
      var pending = null;
      var ask = function (url, target) {
        pending = { url: url, target: target };
        $('[data-dialog-save]').disabled = $('[data-save]').disabled;
        dialog.showModal();
      };
      $$('[data-goto]').forEach(function (link) {
        link.addEventListener('click', function (event) {
          if (isDirty() && !event.metaKey && !event.ctrlKey) {
            event.preventDefault();
            ask(link.href, link.dataset.goto);
          }
        });
      });
      form.addEventListener('submit', function (event) {
        var button = event.submitter;
        if (button && button.hasAttribute('data-continue') && root.dataset.nextReached === '1' && isDirty()) {
          event.preventDefault();
          ask(button.dataset.nextUrl, button.dataset.next);
          return;
        }
        leaving = true;
      });
      $('[data-dialog-stay]').addEventListener('click', function () { dialog.close(); });
      $('[data-dialog-leave]').addEventListener('click', function () {
        leaving = true;
        window.location.href = pending.url;
      });
      $('[data-dialog-save]').addEventListener('click', function () {
        $('[data-goto-field]').value = pending.target;
        dialog.close();
        leaving = true;
        form.submit();
      });
    }

    /* Address search */
    function search(box, onPick, onType) {
      var input = $('[data-search-input]', box);
      var list = $('[data-search-list]', box);
      var timer = null;
      var last = 0;
      var active = -1;
      var places = [];

      function close() {
        list.hidden = true;
        active = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
      }

      function pick(place) {
        input.value = place.address;
        close();
        onPick(place);
        changed();
      }

      function show(found) {
        places = found;
        list.textContent = '';
        if (!found.length) {
          var empty = document.createElement('li');
          empty.textContent = list.dataset.empty;
          list.appendChild(empty);
        }
        found.forEach(function (place, index) {
          var item = document.createElement('li');
          item.id = list.id + '-' + index;
          item.setAttribute('role', 'option');
          item.textContent = place.address;
          item.addEventListener('mousedown', function (event) {
            event.preventDefault();
            pick(place);
          });
          list.appendChild(item);
        });
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
      }

      function find(text) {
        var id = ++last;
        var data = new FormData();
        data.append('query', text);
        return post('search', data).then(function (answer) {
          return id === last && answer.ok ? answer.places : null;
        });
      }

      input.addEventListener('input', function () {
        onType();
        clearTimeout(timer);
        last++;
        if (input.value.trim().length < 4) {
          close();
          return;
        }
        timer = setTimeout(function () {
          find(input.value).then(function (found) {
            if (found && document.activeElement === input) {
              show(found);
            }
          }).catch(close);
        }, 300);
      });
      input.addEventListener('keydown', function (event) {
        if (list.hidden) {
          return;
        }
        if (event.key === 'Escape') {
          close();
        } else if (event.key === 'Enter' && active >= 0) {
          event.preventDefault();
          pick(places[active]);
        } else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && places.length) {
          event.preventDefault();
          if (event.key === 'ArrowDown') {
            active = (active + 1) % places.length;
          } else {
            active = active <= 0 ? places.length - 1 : active - 1;
          }
          $$('li', list).forEach(function (item, index) {
            item.setAttribute('aria-selected', String(index === active));
          });
          input.setAttribute('aria-activedescendant', list.id + '-' + active);
        }
      });
      input.addEventListener('blur', close);

      return { find: find, pick: pick, show: show, input: input };
    }

    /* 1. Conectar */
    function connectStep(connect) {
      var verified = { prod: connect.dataset.verifiedProd === '1', test: connect.dataset.verifiedTest === '1' };
      var tested = { prod: false, test: false };
      var run = 0;
      var environment = function () { return $('[name=environment]:checked').value; };

      function paint(error) {
        var ok = verified[environment()];
        $('[data-ok]').hidden = !(ok && tested[environment()]);
        $('[data-error]').hidden = !error;
        $('[data-error-text]').textContent = error || '';
        $('[data-idle]').hidden = ok || !!error;
        $('[data-needs-test]').hidden = ok;
        $('[data-save]').disabled = !ok;
        $('[data-continue]').disabled = !ok;
      }

      $$('[data-env] input').forEach(function (input) {
        input.addEventListener('input', function () {
          run++;
          verified[input.closest('[data-env]').dataset.env] = false;
          paint('');
        });
      });
      $$('[name=environment]').forEach(function (input) {
        input.addEventListener('change', function () {
          run++;
          paint('');
        });
      });

      var button = $('[data-test]');
      var text = button.textContent;
      button.addEventListener('click', function () {
        var target = environment();
        var id = ++run;
        button.disabled = true;
        button.textContent = button.dataset.testing;
        post('test', new FormData(form)).catch(function () {
          return { ok: false, message: button.dataset.network };
        }).then(function (answer) {
          button.disabled = false;
          button.textContent = text;
          // The credentials were edited while Moova was answering.
          if (id !== run) {
            return;
          }
          verified[target] = answer.ok;
          tested[target] = answer.ok;
          paint(answer.ok ? '' : answer.message);
        });
      });

      $$('[data-reveal]').forEach(function (toggle) {
        var input = toggle.parentNode.querySelector('input');
        var mask = input.defaultValue;
        var reveal = function () {
          input.type = 'text';
          toggle.textContent = toggle.dataset.hide;
        };
        toggle.addEventListener('click', function () {
          if (input.type === 'text') {
            input.type = 'password';
            toggle.textContent = toggle.dataset.show;
            return;
          }
          if (mask === '' || input.value !== mask) {
            reveal();
            return;
          }
          var data = new FormData();
          data.append('environment', toggle.closest('[data-env]').dataset.env);
          post('reveal', data).then(function (answer) {
            if (!answer.ok) {
              return;
            }
            var wasClean = !isDirty();
            input.value = answer.secret;
            if (wasClean) {
              initial = snapshot();
            }
            reveal();
          });
        });
      });
      paint($('[data-error-text]').textContent);
    }

    /* 2. Origen */
    function originStep(origin) {
      function setPlace(id, address) {
        $('[data-place-id]').value = id;
        $('[data-place-for]').value = address;
        $('[data-valid]').hidden = !id;
        $('[data-maps]').href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(address) + '&query_place_id=' + encodeURIComponent(id);
        var error = $('#error-address', origin);
        var suggestions = $('[data-suggestions]');
        if (id && error) {
          error.remove();
          $('[data-search-input]').classList.remove('has-error');
        }
        if (suggestions) {
          suggestions.remove();
        }
      }

      var box = search($('[data-search]'), function (place) { setPlace(place.id, place.address); }, function () { setPlace('', ''); });
      var store = $('[data-store-address]');
      if (!store) {
        return;
      }
      store.addEventListener('click', function () {
        var address = store.dataset.storeAddress;
        store.disabled = true;
        box.find(address).catch(function () { return []; }).then(function (places) {
          var number = address.split(',')[0].match(/\d+/);
          store.disabled = false;
          places = places || [];
          if (places.length && (!number || places[0].main.indexOf(number[0]) >= 0)) {
            box.pick(places[0]);
            $('[data-store-tip]').hidden = true;
            return;
          }
          // Not sure it is the same place: the merchant decides.
          box.input.value = address;
          setPlace('', '');
          box.input.focus();
          box.show(places);
          changed();
        });
      });
    }

    /* 3. Checkout */
    function checkoutStep(checkout) {
      var texts = $('[data-preview]').dataset;
      var blocks = $$('[data-type]').filter(function (block) { return block.hasAttribute('data-example'); });

      function fill(text, values) {
        return values.reduce(function (result, value, index) {
          return result.replace('%' + (index + 1), function () { return value; });
        }, text);
      }

      // Same rules as MoovaSettings::parseAmount and formatAmount.
      function parse(text) {
        text = String(text).replace(/[\s$]/g, '');
        if (text.indexOf(',') >= 0) {
          text = text.replace(/\./g, '').replace(',', '.');
        } else if (/^\d{1,3}(\.\d{3})+$/.test(text)) {
          text = text.replace(/\./g, '');
        }
        return /^\d{1,12}(\.\d{1,6})?$/.test(text) ? parseFloat(text) : 0;
      }

      function money(value) {
        var parts = (Math.round(value * 100) / 100).toFixed(2).split('.');
        return checkout.dataset.currency + ' ' + parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (parts[1] === '00' ? '' : ',' + parts[1]);
      }

      function amount(block, name) { return parse($('[data-amount=' + name + ']', block).value); }
      function mode(block) { return $('[name$="[mode]"]:checked', block).value; }

      function open(block, isOpen) {
        var button = $('[data-open]', block);
        block.classList.toggle('is-closed', !isOpen);
        button.setAttribute('aria-expanded', String(isOpen));
        $('span', button).textContent = isOpen ? button.dataset.close : button.dataset.edit;
      }

      function chip(text, isWarning) {
        var element = document.createElement('span');
        element.className = 'moova-pill' + (isWarning ? ' moova-pill--warning' : '');
        element.textContent = text;
        return element;
      }

      function join(names) {
        return names.length > 1 ? names.slice(0, -1).join(', ') + ' ' + texts.textAnd.trim() + ' ' + names[names.length - 1] : names[0];
      }

      function summarize(block) {
        var zones = $$('[data-zone]', block);
        var names = zones.filter(function (zone) { return zone.checked; }).map(function (zone) { return zone.dataset.zoneName; });
        var where = texts.textNozones;
        var price = texts.textMoova;
        if (names.length) {
          where = names.length === zones.length ? texts.textAllzones : join(names);
        }
        if (mode(block) === 'fixed') {
          price = fill(texts.textFixed, [money(amount(block, 'fixed'))]);
        } else if (mode(block) === 'range') {
          price = fill(texts.textRange, [money(amount(block, 'min')), money(amount(block, 'max'))]);
        }
        var summary = $('[data-summary]', block);
        summary.textContent = '';
        summary.appendChild(chip(where, !names.length));
        summary.appendChild(chip(price));
        if ($('[data-free]', block).checked) {
          summary.appendChild(chip(fill(texts.textFree, [money(amount(block, 'free_from'))])));
        }
      }

      function examplePrice(block) {
        var price = parseFloat(block.dataset.example);
        if (mode(block) === 'fixed') {
          price = amount(block, 'fixed');
        } else if (mode(block) === 'range') {
          price = Math.max(price, amount(block, 'min'));
          price = amount(block, 'max') > 0 ? Math.min(price, amount(block, 'max')) : price;
        }
        return price + amount(block, 'extra');
      }

      function paint() {
        var selected = $('[data-preview-zone]:checked');
        var free = $('[data-preview-free]');
        var isFirst = true;
        free.textContent = '';
        blocks.forEach(function (block) {
          summarize(block);
          var option = $('[data-preview-type="' + block.dataset.type + '"]');
          var zone = selected && $('[data-zone][value="' + selected.value + '"]', block);
          var isShown = $('[data-on]', block).checked && !!zone && zone.checked;
          option.hidden = !isShown;
          option.classList.toggle('is-first', isShown && isFirst);
          $('[data-preview-name]', option).textContent = $('[data-name]', block).value;
          $('[data-preview-delay]', option).textContent = $('[data-delay]', block).value;
          $('[data-preview-price]', option).textContent = money(examplePrice(block));
          $('[data-preview-logo]', option).hidden = !$('[data-logo]').checked;
          if (!isShown) {
            return;
          }
          isFirst = false;
          if ($('[data-free]', block).checked && amount(block, 'free_from') > 0) {
            var line = document.createElement('span');
            line.textContent = fill(texts.freeText, [block.dataset.label, money(amount(block, 'free_from'))]);
            free.appendChild(line);
          }
        });
        $('[data-preview-none]').hidden = !isFirst;
      }

      var hasOpen = false;
      blocks.forEach(function (block) {
        var isOn = $('[data-on]', block).checked;
        open(block, !!$('.moova-field-error', block) || (isOn && !hasOpen));
        hasOpen = hasOpen || isOn;
        $('[data-open]', block).addEventListener('click', function () {
          open(block, block.classList.contains('is-closed'));
        });
        $('[data-on]', block).addEventListener('change', function (event) { open(block, event.target.checked); });
        $('[data-copy]', block).addEventListener('click', function (event) {
          var source = $('[data-example][data-type="' + event.currentTarget.dataset.copy + '"]');
          $$('[data-amount]', block).forEach(function (input) {
            input.value = $('[data-amount=' + input.dataset.amount + ']', source).value;
          });
          $('[name$="[mode]"][value=' + mode(source) + ']', block).checked = true;
          $('[data-free]', block).checked = $('[data-free]', source).checked;
          changed();
        });
      });
      form.addEventListener('moova:change', paint);
      paint();
    }

    /* 4. Estados */
    function statesStep(button) {
      button.addEventListener('click', function () {
        $$('[data-recommended]').forEach(function (select) { select.value = select.dataset.recommended; });
        changed();
      });
      $('#moova-ready').addEventListener('change', function () { $('[name=mode][value=auto]').checked = true; });
    }

    /* 5. Probar */
    function testStep() {
      var detail = $('[data-place-for]');
      var button = $('[data-quote-button]');
      var text = button.textContent;
      search($('[data-search]'), function (place) { detail.value = place.address; }, function () { detail.value = ''; });
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        button.disabled = true;
        button.textContent = button.dataset.working;
        post('quote', new FormData(form)).then(function (answer) {
          if (answer.ok) {
            $('[data-quote-result]').innerHTML = answer.html;
          }
        }).catch(function () {}).then(function () {
          button.disabled = false;
          button.textContent = text;
        });
      });
    }

    var steps = [
      ['[data-connect]', connectStep],
      ['[data-origin]', originStep],
      ['[data-checkout]', checkoutStep],
      ['[data-recommended-button]', statesStep],
      ['[data-quote]', testStep]
    ];
    steps.forEach(function (step) {
      var element = $(step[0]);
      if (element) {
        step[1](element);
      }
    });
    refreshDirty();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
}());
