(() => {
  const page = document.querySelector('[data-label-printing]');
  if (!page) return;

  const options = page.querySelector('[data-label-options]');
  const preview = page.querySelector('[data-label-preview]');
  const count = page.querySelector('[data-label-count]');
  const printButton = page.querySelector('[data-print-labels]');
  const widthInput = page.querySelector('[data-label-width]');
  const heightInput = page.querySelector('[data-label-height]');
  const type = page.dataset.labelType;

  function textElement(tag, className, text) {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
  }

  function copyLabel(row) {
    const label = document.createElement('article');
    label.className = 'book-label book-label--copy';
    label.append(
      textElement('h4', 'book-label-title', row.dataset.title),
      textElement('p', 'book-label-author', row.dataset.author),
    );
    const barcode = row.querySelector('[data-barcode-svg] svg')?.cloneNode(true);
    if (barcode) {
      const graphic = document.createElement('div');
      graphic.className = 'book-label-barcode';
      graphic.append(barcode);
      label.append(graphic);
    }
    label.append(textElement('strong', 'book-label-code', row.dataset.barcode || ''));
    if (row.dataset.callNumber) {
      label.append(textElement('p', 'book-label-call-number', row.dataset.callNumber));
    }
    if (row.dataset.shelf) {
      label.append(textElement('p', 'book-label-shelf', `Rak ${row.dataset.shelf}`));
    }
    return label;
  }

  function callNumberLabel(row) {
    const label = document.createElement('article');
    label.className = 'book-label book-label--spine';
    label.append(textElement('strong', 'book-label-spine-number', row.dataset.callNumber || 'Call number belum tersedia'));
    if (row.dataset.classification && row.dataset.classification !== row.dataset.callNumber) {
      label.append(textElement('span', 'book-label-classification', `Klasifikasi ${row.dataset.classification}`));
    }
    label.append(
      textElement('span', 'book-label-title', row.dataset.title),
      textElement('span', 'book-label-author', row.dataset.author),
    );
    if (row.dataset.shelf) label.append(textElement('span', 'book-label-shelf', `Rak ${row.dataset.shelf}`));
    return label;
  }

  function updateSize() {
    const width = Number(widthInput.value);
    const height = Number(heightInput.value);
    if (width >= Number(widthInput.min) && width <= Number(widthInput.max)) {
      preview.style.setProperty('--label-width', `${width}mm`);
    }
    if (height >= Number(heightInput.min) && height <= Number(heightInput.max)) {
      preview.style.setProperty('--label-height', `${height}mm`);
    }
  }

  function render() {
    if (!options) return;
    const selected = [...options.querySelectorAll('[data-label-row]')]
      .filter((row) => row.querySelector('[data-label-choice]').checked);
    preview.replaceChildren();
    let labelCount = 0;

    selected.forEach((row) => {
      const quantityInput = row.querySelector('[data-label-quantity]');
      const quantity = type === 'copy'
        ? Math.min(50, Math.max(1, Number(quantityInput.value) || 1))
        : 1;
      if (quantityInput && quantityInput.value !== String(quantity)) {
        quantityInput.value = String(quantity);
      }
      for (let index = 0; index < quantity; index += 1) {
        preview.append(type === 'copy' ? copyLabel(row) : callNumberLabel(row));
        labelCount += 1;
      }
    });

    if (labelCount === 0) {
      preview.append(textElement('p', 'label-preview-empty', 'Belum ada label dipilih.'));
    }
    count.textContent = selected.length
      ? `${labelCount} label siap dicetak dari ${selected.length} ${type === 'copy' ? 'eksemplar' : 'buku'} terpilih.`
      : `Pilih ${type === 'copy' ? 'eksemplar' : 'buku'} untuk melihat pratinjau.`;
    printButton.disabled = labelCount === 0;
    updateSize();
  }

  options?.addEventListener('change', (event) => {
    if (event.target.matches('[data-label-choice]')) {
      const row = event.target.closest('[data-label-row]');
      const quantity = row.querySelector('[data-label-quantity]');
      if (quantity) quantity.disabled = !event.target.checked;
    }
    render();
  });
  options?.addEventListener('input', (event) => {
    if (event.target.matches('[data-label-quantity]')) render();
  });
  widthInput.addEventListener('input', updateSize);
  heightInput.addEventListener('input', updateSize);
  printButton.addEventListener('click', () => window.print());
})();
