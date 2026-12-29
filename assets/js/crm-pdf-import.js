(function () {
  'use strict';
  var form = document.getElementById('crmUploadForm');
  if (!form) return;
  var fileInput = document.getElementById('crmUploadFile');
  var status = document.getElementById('crmRecognitionStatus');
  var button = document.getElementById('crmAnalyseButton');
  var manual = document.getElementById('crmManualPdf');
  var reference = document.getElementById('crmPdfReference');
  var autoSave = document.getElementById('crmAutoSave');
  autoSave.hidden = false;
  var busy = false;
  function load(url, ready) {
    if (ready()) return Promise.resolve();
    return new Promise(function (resolve, reject) {
      var script = document.createElement('script');
      script.src = url;
      script.onload = resolve;
      script.onerror = function () { reject(new Error('The PDF reading tools could not load. Check your connection or use manual review.')); };
      document.head.appendChild(script);
    });
  }
  function isPdf() { return fileInput.files[0] && /\.pdf$/i.test(fileInput.files[0].name); }
  function needsAnalysis() { return fileInput.files[0] && /\.(pdf|jpe?g|png|webp|xlsx|xls|ods)$/i.test(fileInput.files[0].name); }
  function isExcel() { return fileInput.files[0] && /\.(xlsx|xls|ods)$/i.test(fileInput.files[0].name); }
  function showStatus(message, error) {
    status.textContent = message;
    status.className = 'col-12 small ' + (error ? 'text-danger' : 'text-muted');
  }
  function setBusy(value) {
    busy = value;
    button.disabled = value;
    autoSave.disabled = value;
    manual.disabled = value;
    fileInput.disabled = value;
  }
  fileInput.addEventListener('change', function () {
    var previous = document.getElementById('crmReviewPanel');
    if (previous) previous.remove();
    manual.hidden = !needsAnalysis();
    document.getElementById('crmManualCountLabel').hidden = !needsAnalysis();
    reference.replaceChildren();
    document.getElementById('crmPdfRows').value = '';
    showStatus('');
  });
  // Look for a short descending stroke followed by a longer rising stroke.
  // Discard straight grid lines and checkbox borders before measuring the ink.
  function hasTick(canvas, x, y, radius) {
    var r = Math.round(radius), size = 2 * r;
    if (!canvas || r < 5 || x < r || y < r || x+r > canvas.width || y+r > canvas.height) return false;
    var pixels = canvas.getContext('2d').getImageData(Math.round(x-r), Math.round(y-r), size, size).data;
    var ink = [], counts = new Array(size).fill(0);
    for (var j = 0; j < size; j++) {
      var row = [];
      for (var i = 0; i < size; i++) {
        var k = 4 * (j * size + i);
        if (pixels[k+3] > 128 && (pixels[k]+pixels[k+1]+pixels[k+2])/3 < 165) row.push(i);
      }
      if (row.length < size * 0.65) row.forEach(function (col) {
        counts[col]++;
        (ink[col] || (ink[col] = [])).push(j);
      });
    }
    var points = [];
    ink.forEach(function (ys, col) {
      if (counts[col] < size * 0.65 && ys[ys.length-1]-ys[0] < size * 0.38)
        points.push([col, ys[Math.floor(ys.length/2)]]);
    });
    if (points.length < size * 0.28) return false;
    var left = points[0], right = points[points.length-1];
    if (points.length < (right[0]-left[0])*0.75) return false;
    var tip = points.reduce(function (a,b) { return a[1] > b[1] ? a : b; });
    var ratio = (tip[0]-left[0])/(right[0]-left[0]);
    return ratio > 0.1 && ratio < 0.6 && tip[1]-left[1] > size*0.09 &&
      tip[1]-right[1] > size*0.21 && right[1] < left[1];
  }
  function extractLines(data, canvas) {
    var columns = {};
    function marked(key, words, box) {
      var head = columns[key];
      if (!head || !box || box.y0 <= head.y1) return false;
      var x = (head.x0 + head.x1)/2, y = (box.y0 + box.y1)/2;
      var height = Math.max(1, box.y1-box.y0);
      var radius = Math.min(height, (head.x1-head.x0)*0.65);
      Object.keys(columns).forEach(function (other) {
        var b = columns[other];
        if (other !== key) radius = Math.min(radius, Math.abs(x-(b.x0+b.x1)/2)*0.46);
      });
      var token = words.find(function (w) {
        return w.bbox && Math.abs((w.bbox.x0+w.bbox.x1)/2-x) < radius;
      });
      if (token && /^(?:✓|✔|☑|✅|yes|1|true)$/i.test(token.text.trim())) return true;
      if (token && /^(?:no|0|false|x|☐)$/i.test(token.text.trim())) return false;
      return hasTick(canvas, x, y, radius);
    }
    var lines = data.lines || [];
    var rows = [];
    lines.forEach(function (line) {
      var words = line.words || [];
      var text = words.length ? words.map(function (word) { return word.text; }).join(' ') : String(line.text || '').trim();
      var match = text.match(/(?:\+?\b94|\b0)(?:[ \t()-]*\d){9}\b/) ||
        text.match(/\b[1-9]\d{8}\b/);
      var numbered = /^\d{1,3}[.)]?\s/.test(text);
      if (!match && !numbered) {
        words.forEach(function (word) {
          var label = word.text.toLowerCase().replace(/[^a-z0-9]/g, '');
          if (!word.bbox) return;
          if (label === '3cx') columns.cx = word.bbox;
          if (label === 'wh' || label === 'whatsapp') columns.wh = word.bbox;
          if (label === 'nw' || label === 'nowhatsapp') columns.nw = word.bbox;
        });
        return;
      }
      if (/^(?:date|summary|duration|phone|karat|outgoing|incoming)\b/i.test(text) && !match) return;
      var confidence = Number(line.confidence || 0);
      var region = null;
      var phoneConfidence = confidence;
      if (match && words.length) {
        var offset = 0;
        var phoneWords = words.filter(function (word) {
          var start = offset;
          offset += String(word.text).length + 1;
          return start < match.index + match[0].length && offset - 1 > match.index;
        });
        if (phoneWords.length && phoneWords.every(function (word) { return !!word.bbox; })) {
          phoneConfidence = Math.min.apply(null, phoneWords.map(function (word) { return Number(word.confidence || 0); }));
          region = {left: Math.min.apply(null, phoneWords.map(function (word) { return word.bbox.x0; })), top: Math.min.apply(null, phoneWords.map(function (word) { return word.bbox.y0; })), right: Math.max.apply(null, phoneWords.map(function (word) { return word.bbox.x1; })), bottom: Math.max.apply(null, phoneWords.map(function (word) { return word.bbox.y1; }))};
        }
      }
      var phone = match ? match[0].replace(/\D/g, '') : '';
      var remainder = match ? text.slice(match.index + match[0].length) : text.replace(/^\d{1,3}[.)]?\s+/, '');
      var duration = remainder.match(/\b(\d{1,4})[.:]([0-5]\d)\b/);
      var description = remainder;
      if (duration) description = description.replace(duration[0], ' ');
      description = description.replace(/^[\s|:;,.-]+|[\s|:;,.-]+$/g, '').replace(/\s+/g, ' ');
      // Preserve readable wording rather than guessing a category or correcting handwriting.
      var needsReview = !phone || phone.length === 9 || confidence < 85 || phoneConfidence < 85;
      var box = region ? {y0: region.top, y1: region.bottom} : line.bbox;
      var cx = marked('cx', words, box);
      var wh = marked('wh', words, box) && !marked('nw', words, box);
      rows.push({is_3cx: cx ? '1' : '', whatsapp: wh ? 'yes' : '', phone: phone, description: description, duration: duration ? duration[1] + '.' + duration[2] : '', phoneRegion: region, needsReview: needsReview});
    });
    return rows;
  }
  async function preview(rows, saveNow) {
    if (rows.length > 100) throw new Error('More than 100 candidate rows were detected. Split this PDF into smaller files.');
    document.getElementById('crmPdfRows').value = JSON.stringify(rows);
    // Build before disabling inputs; the PDF must remain in FormData.
    fileInput.disabled = false;
    var body = new FormData(form);
    fileInput.disabled = true;
    var response = await fetch(form.action || location.href, {method: 'POST', body: body, credentials: 'same-origin'});
    var doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    var panel = doc.getElementById('crmReviewPanel');
    if (!response.ok || !panel) {
      var error = doc.querySelector('.alert-danger');
      throw new Error(error ? error.textContent : 'Could not open the review. Your session may have expired; sign in again.');
    }
    var previous = document.getElementById('crmReviewPanel');
    if (previous) previous.remove();
    const review = document.importNode(panel, true);
    reference.parentElement.after(review);
    initReview(review);
    var tableRows = review.querySelectorAll('tbody tr');
    var uncertain = 0;
    rows.forEach(function (row, index) {
      if (!row.needsReview || !tableRows[index]) return;
      uncertain++;
      tableRows[index].classList.add('table-warning');
      tableRows[index].cells[0].append(' Check');
    });
    var message = document.createElement('p');
    message.setAttribute('role', 'status');
    if (uncertain) {
      saveNow = false;
      message.textContent = 'Not saved yet. Check highlighted readings against the original, then click Save.';
      review.querySelector('form').before(message);
    }
    if (saveNow) {
      showStatus('Saving calls...');
      review.querySelector('form').requestSubmit();
      return;
    }
    showStatus(uncertain ? message.textContent : tableRows.length + ' rows ready for review. Use Recheck to find unclear fields.');
    document.getElementById('crmReviewPanel').scrollIntoView({behavior: 'smooth'});
  }
  async function renderPdf(file) {
    await load('https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js', function () { return !!window.pdfjsLib; });
    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
    var pdf = await window.pdfjsLib.getDocument({data: new Uint8Array(await file.arrayBuffer()), isEvalSupported: false}).promise;
    if (pdf.numPages > 5) { await pdf.destroy(); throw new Error('Choose a PDF with no more than five pages.'); }
    reference.replaceChildren();
    var canvases = [];
    try {
      for (var pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
        showStatus('Reading PDF page ' + pageNumber + ' of ' + pdf.numPages + '…');
        var page = await pdf.getPage(pageNumber);
        var base = page.getViewport({scale: 1});
        var viewport = page.getViewport({scale: Math.min(2.5, 2200 / Math.max(base.width, base.height))});
        var canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        canvas.style.cssText = 'display:block;max-width:100%;height:auto;margin:12px auto;border:1px solid #ddd';
        canvas.setAttribute('aria-label', 'Uploaded scan, page ' + pageNumber);
        await page.render({canvasContext: canvas.getContext('2d'), viewport: viewport}).promise;
        reference.appendChild(canvas);
        canvases.push(canvas);
      }
    } finally { await pdf.destroy(); }
    return canvases;
  }
  async function renderImage(file) {
    var bitmap = await createImageBitmap(file);
    try {
      var scale = Math.min(1, 3000 / Math.max(bitmap.width, bitmap.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      canvas.style.cssText = 'display:block;max-width:100%;height:auto;margin:12px auto;border:1px solid #ddd';
      var context = canvas.getContext('2d');
      context.fillStyle = '#fff';
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      reference.replaceChildren(canvas);
      return [canvas];
    } finally { bitmap.close(); }
  }
  function spreadsheetRows(matrix) {
    var aliases = {phone: ['phone','phonenumber','telephone','mobile','mobilenumber','contactnumber'], description: ['description','details','conversation','reason'], duration: ['duration','durationmmss','durationminutes','callduration'], is_3cx: ['3cx','is3cx'], whatsapp: ['wh','whatsapp','whatsappcontacted'], noWhatsapp: ['nw','nowhatsapp']};
    var headerIndex = -1, mapping = {};
    for (var i = 0; i < Math.min(matrix.length, 30); i++) {
      var headers = matrix[i].map(function (cell) { return String(cell).toLowerCase().replace(/[^a-z0-9]/g, ''); });
      var candidate = {};
      Object.keys(aliases).forEach(function (key) { candidate[key] = headers.findIndex(function (header) { return aliases[key].includes(header); }); });
      if (Object.values(candidate).some(function (index) { return index >= 0; })) { headerIndex = i; mapping = candidate; break; }
    }
    if (headerIndex < 0) throw new Error('No CRM detail column found. Add column headings or use manual review.');
    function flag(value) {
      var text = String(value).trim().toLowerCase();
      if (['1','yes','y','true','✓','✔','☑','✅','wh'].includes(text)) return '1';
      if (['0','no','n','false','nw','n/w'].includes(text)) return '0';
      return '';
    }
    return matrix.slice(headerIndex + 1).filter(function (cells) { return cells.some(function (cell) { return String(cell).trim() !== ''; }); }).map(function (cells) {
      function value(key) { return mapping[key] < 0 ? '' : String(cells[mapping[key]] || '').trim(); }
      var rawPhone = value('phone'), phone = rawPhone.replace(/[\s()+-]/g, '');
      if (!/^\d{9,15}$/.test(phone)) phone = '';
      var duration = value('duration');
      if (/^\d+:[0-5]\d$/.test(duration)) duration = duration.replace(':', '.');
      if (!/^\d+(?:\.[0-5]\d)?$/.test(duration)) duration = '';
      var whatsapp = flag(value('whatsapp')), noWhatsapp = flag(value('noWhatsapp'));
      if (noWhatsapp === '1') whatsapp = whatsapp === '1' ? '' : '0';
      return {phone: phone, description: value('description'), duration: duration, is_3cx: flag(value('is_3cx')), whatsapp: whatsapp === '1' ? 'yes' : (whatsapp === '0' ? 'no' : '')};
    });
  }
  async function readExcel(file, manualOnly) {
    await load('../assets/js/vendor/xlsx.full.min.js', function () { return !!window.XLSX; });
    var book = window.XLSX.read(await file.arrayBuffer(), {type: 'array', sheetRows: 132, cellFormula: false, cellHTML: false});
    reference.replaceChildren();
    var allRows = [];
    if (book.SheetNames.length > 10) throw new Error('Choose a workbook with no more than 10 sheets.');
    book.SheetNames.forEach(function (name) {
      var matrix = window.XLSX.utils.sheet_to_json(book.Sheets[name], {header: 1, raw: false, defval: '', blankrows: false});
      if (!matrix.length) return;
      var heading = document.createElement('h3'); heading.textContent = name; reference.appendChild(heading);
      var wrapper = document.createElement('div'); wrapper.className = 'table-responsive';
      var table = document.createElement('table'); table.className = 'table table-sm';
      matrix.slice(0, 131).forEach(function (cells) {
        var tr = table.insertRow();
        cells.slice(0, 20).forEach(function (cell) { tr.insertCell().textContent = String(cell); });
      });
      wrapper.appendChild(table); reference.appendChild(wrapper);
      if (!manualOnly) allRows = allRows.concat(spreadsheetRows(matrix));
    });
    if (!manualOnly && (!allRows.length || allRows.length > 100)) throw new Error('Import 1–100 data rows at a time. Split larger workbooks into smaller files.');
    return allRows;
  }
  function withTimeout(task, ms) {
    var timer;
    var timeout = new Promise(function (_, reject) {
      timer = setTimeout(function () { reject(new Error('Scan analysis timed out.')); }, ms);
    });
    return Promise.race([task, timeout]).finally(function () { clearTimeout(timer); });
  }
  async function openBlankReview() {
    var count = Number(document.getElementById('crmManualCount').value);
    if (!Number.isInteger(count) || count < 1 || count > 100) throw new Error('Choose 1–100 manual rows.');
    await preview(Array.from({length: count}, function () { return {phone: '', description: '', duration: ''}; }));
  }
  async function analyse(manualOnly, saveNow) {
    if (busy || !form.reportValidity() || (!needsAnalysis() && !saveNow)) return;
    var file = fileInput.files[0];
    if (file.size > 20 * 1024 * 1024) { showStatus('Choose a file smaller than 20 MB.', true); return; }
    setBusy(true);
    var worker;
    try {
      showStatus('Opening file…');
      if (/\.csv$/i.test(file.name)) { await preview([], saveNow); return; }
      if (isExcel()) {
        var excelRows = await readExcel(file, manualOnly);
        if (!manualOnly) { await preview(excelRows, saveNow); return; }
      }
      var canvases = isExcel() ? [] : (isPdf() ? await renderPdf(file) : await renderImage(file));
      if (manualOnly) { await openBlankReview(); return; }
      var rows = [];
      var recognising = true;
      showStatus('Starting scan analysis…');
      await withTimeout(load('https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js', function () { return !!window.Tesseract; }), 15000);
      worker = await withTimeout(window.Tesseract.createWorker('eng', 1, {
        workerPath: 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/worker.min.js',
        corePath: 'https://cdn.jsdelivr.net/npm/tesseract.js-core@5.1.1',
        langPath: new URL('../assets/js/vendor', document.baseURI).href,
        logger: function (event) { if (recognising) showStatus('Analysing handwriting: ' + event.status + (typeof event.progress === 'number' ? ' ' + Math.round(event.progress * 100) + '%' : '')); }
      }), 30000);
      for (var i = 0; i < canvases.length; i++) {
        await worker.setParameters({tessedit_char_whitelist: '', tessedit_pageseg_mode: '3'});
        var result = await withTimeout(worker.recognize(canvases[i]), 60000);
        var pageRows = extractLines(result.data, canvases[i]);
        if (rows.length + pageRows.length > 100) throw new Error('More than 100 candidate rows detected. Split the PDF into smaller files.');
        await worker.setParameters({tessedit_char_whitelist: '0123456789', tessedit_pageseg_mode: '7'});
        for (var rowIndex = 0; rowIndex < pageRows.length; rowIndex++) {
          var row = pageRows[rowIndex], region = row.phoneRegion;
          if (region) {
            showStatus('Checking phone digits, page ' + (i + 1) + ', row ' + (rowIndex + 1) + '…');
            var left = Math.max(0, region.left - 3), top = Math.max(0, region.top - 3);
            var right = Math.min(canvases[i].width, region.right + 3), bottom = Math.min(canvases[i].height, region.bottom + 3);
            var digitResult = await withTimeout(worker.recognize(canvases[i], {rectangle: {left: left, top: top, width: right - left, height: bottom - top}}), 15000);
            var digits = String(digitResult.data.text || '').replace(/\s/g, '');
            if (/^0\d{9}$/.test(digits) && Number(digitResult.data.confidence) >= 85) {
              // Conflicting readings must be resolved by the reviewer.
              if (row.phone && row.phone !== digits) row.needsReview = true;
              else row.phone = digits;
            }
          }
          delete row.phoneRegion;
        }
        if (!pageRows.length) throw new Error('No readable rows on page ' + (i + 1) + '.');
        rows = rows.concat(pageRows);
      }
      if (!rows.length) throw new Error('No reliable rows detected. Choose Review PDF manually to enter the rows while viewing the scan.');
      recognising = false;
      await preview(rows, saveNow);
    } catch (error) {
      if (recognising) {
        recognising = false;
        try {
          if (rows.length) await preview(rows);
          showStatus((error.message || 'Scan incomplete.') + (rows.length
            ? ' Only part of the file was read. Check the rows before saving.'
            : ' Nothing saved. Try a clearer scan or choose Review file manually.'), true);
        } catch (failure) { showStatus(failure.message, true); }
      } else showStatus(error.message || 'Could not open review.', true);
    } finally {
      if (worker) worker.terminate().catch(function () {});
      setBusy(false);
    }
  }
  function initDescription(select) {
    var textarea = select.closest('td').querySelector('.js-description-text');
    var custom = select.value === '__custom__' ? textarea.value : '';
    textarea.hidden = select.value !== '__custom__';
    select.addEventListener('change', function () {
      if (!textarea.hidden) custom = textarea.value;
      textarea.hidden = select.value !== '__custom__';
      textarea.value = textarea.hidden ? select.value : custom;
      if (!textarea.hidden) textarea.focus();
    });
  }
  function initReview(panel) {
    if (!panel) return;
    panel.querySelectorAll('.js-description-shortcut').forEach(initDescription);
    panel.querySelectorAll('[data-unclear]').forEach(function (box) {
      box.indeterminate = true;
      box.addEventListener('change', function () {
        var edited = document.createElement('input');
        edited.type = 'hidden';
        edited.name = box.name.slice(0, -1) + '_edited]';
        edited.value = '1';
        box.after(edited);
      }, {once: true});
    });
    var status = panel.querySelector('#crmCheckStatus');
    var last;
    function clearCheck(event) {
      event.target.classList.remove('needs-check');
      status.textContent = '';
    }
    panel.addEventListener('input', clearCheck);
    panel.addEventListener('change', clearCheck);
    panel.querySelector('#crmRecheck').addEventListener('click', function () {
      var missing = [];
      panel.querySelectorAll('.needs-check').forEach(function (el) { el.classList.remove('needs-check'); });
      panel.querySelectorAll('tbody tr').forEach(function (row) {
        if (!row.querySelector('[name$="[include]"]').checked) return;
        var fields = Array.from(row.querySelectorAll('input.form-control, textarea, .form-check-input'));
        if (!fields.some(function (el) {
          return el.type === 'checkbox' ? el.checked || el.indeterminate : el.type !== 'date' && el.value.trim();
        })) return;
        fields.forEach(function (el) {
          if (el.type === 'checkbox' ? !el.indeterminate : el.value.trim()) return;
          var target = el.hidden ? row.querySelector('.js-description-shortcut') : el;
          target.classList.add('needs-check');
          missing.push(target);
        });
      });
      if (!missing.length) { status.textContent = 'No missing fields in selected non-empty rows.'; return; }
      var index = (missing.indexOf(last) + 1) % missing.length;
      last = missing[index];
      status.textContent = (index + 1) + ' of ' + missing.length + ' to check: ' + last.getAttribute('aria-label');
      last.scrollIntoView({block: 'center', inline: 'center'});
      last.focus({preventScroll:true});
    });
  }
  initReview(document.getElementById('crmReviewPanel'));
  form.addEventListener('submit', function (event) {
    if (event.submitter && event.submitter.name === 'manual_entry') return;
    var saveNow = event.submitter === autoSave;
    if (!needsAnalysis() && !saveNow) return;
    event.preventDefault();
    analyse(false, saveNow);
  });
  manual.addEventListener('click', function () { analyse(true); });
})();
