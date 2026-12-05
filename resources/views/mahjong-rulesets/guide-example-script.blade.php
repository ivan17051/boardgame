function setupExampleBuilder(builder, palette, form, insertAtCaret) {
  const type = builder.querySelector('#guideExampleType');
  const slots = builder.querySelector('#guideExampleSlots');
  const caption = builder.querySelector('#guideExampleCaption');
  const insert = builder.querySelector('#guideInsertExample');
  const scoring = builder.querySelector('#guideExampleScoring');
  const calculate = builder.querySelector('#guidePreviewScore');
  const method = builder.querySelector('#guideScoreMethod');
  const status = builder.querySelector('#guideExampleStatus');
  const pointFields = Array.from(form.querySelectorAll('[name^="points["]'));
  let groups;
  let tiles;
  let selected;
  let requestVersion = 0;

  function validExample() {
    if (groups.length > 1) return true;
    const codes = tiles.map(tileCode);
    if (!type.selectedOptions[0].hasAttribute('data-sequence')) {
      return codes.every((code) => code === codes[0]);
    }

    codes.sort();
    return codes.every((code, index) => /^[1-9][mps]$/.test(code)
      && code[1] === codes[0][1] && Number(code[0]) === Number(codes[0][0]) + index);
  }

  function render() {
    requestVersion += 1;
    const complete = tiles.every(Boolean);
    const valid = complete && validExample();
    status.textContent = complete && !valid ? 'Ubin belum sesuai dengan jenis contoh.' : '';
    insert.disabled = !valid;
    calculate.disabled = !complete;
    scoring.hidden = groups.length === 1;
    slots.replaceChildren();

    let index = 0;
    groups.forEach((size) => {
      const group = document.createElement('div');
      group.className = 'd-flex gap-1';
      for (let position = 0; position < size; position += 1) {
        const tile = tiles[index];
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.slot = index;
        button.className = 'btn btn-sm p-1 ' + (index === selected ? 'btn-outline-primary' : 'btn-outline-secondary');
        button.setAttribute('aria-pressed', String(index === selected));
        button.setAttribute('aria-label', 'Slot ' + (index + 1) + (tile ? ', ' + tile.alt : ', kosong'));
        if (tile) {
          button.append(tile.cloneNode());
        } else {
          const empty = document.createElement('span');
          empty.className = 'guide-tile';
          empty.textContent = '+';
          button.append(empty);
        }
        group.append(button);
        index += 1;
      }
      slots.append(group);
    });
  }

  function reset() {
    groups = type.value.split(',').map(Number);
    tiles = Array(groups.reduce((sum, size) => sum + size, 0)).fill(null);
    selected = 0;
    render();
  }

  type.addEventListener('change', reset);
  builder.addEventListener('toggle', () => {
    if (builder.open) palette.open = true;
  });
  slots.addEventListener('click', (event) => {
    const button = event.target.closest('[data-slot]');
    if (!button) return;
    selected = Number(button.dataset.slot);
    render();
    slots.querySelector('[data-slot="' + selected + '"]').focus();
  });

  builder.querySelectorAll('[data-move]').forEach((button) => {
    button.addEventListener('click', () => {
      const target = selected + Number(button.dataset.move);
      if (target < 0 || target >= tiles.length) return;
      [tiles[selected], tiles[target]] = [tiles[target], tiles[selected]];
      selected = target;
      render();
    });
  });

  builder.querySelector('#guideRemoveTile').addEventListener('click', () => {
    tiles[selected] = null;
    render();
  });

  function groupedTiles() {
    let start = 0;
    return groups.map((size) => {
      const group = tiles.slice(start, start + size);
      start += size;
      return group;
    });
  }

  insert.addEventListener('click', () => {
    const example = document.createElement('div');
    example.className = 'guide-example';
    if (caption.value.trim()) {
      const text = document.createElement('p');
      text.className = 'example-caption';
      text.textContent = caption.value.trim();
      example.append(text);
    }
    const hand = document.createElement('div');
    hand.className = 'guide-winning-hand';
    groupedTiles().forEach((tilesInGroup) => {
      const group = document.createElement('div');
      group.className = 'guide-tiles';
      group.append(...tilesInGroup.map((tile) => tile.cloneNode()));
      hand.append(group);
    });
    example.append(hand);
    insertAtCaret(example.outerHTML + '<p><br></p>');
    builder.open = false;
    reset();
    caption.value = '';
  });

  method.addEventListener('change', () => {
    builder.querySelector('#guideScoreDiscarderGroup').hidden = method.value !== 'ron';
  });

  function tileCode(tile) {
    const id = tile.dataset.mahjongTile;
    const suits = { Man: 'm', Pin: 'p', Sou: 's' };
    return suits[id.slice(0, 3)] ? id.slice(3) + suits[id.slice(0, 3)] : id.toLowerCase();
  }

  form.addEventListener('input', (event) => {
    if (builder.contains(event.target) || pointFields.includes(event.target)
        || event.target.name.endsWith('_multiplier')) {
      requestVersion += 1;
      status.textContent = '';
    }
  });

  calculate.addEventListener('click', async () => {
    const version = ++requestVersion;
    status.textContent = 'Menghitung poin…';
    try {
      const response = await fetch(calculate.dataset.url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({
          _token: form.elements._token.value,
          points: Object.fromEntries(pointFields.map((field) => [field.name.slice(7, -1), field.value])),
          ron_multiplier: form.elements.ron_multiplier.value,
          tsumo_multiplier: form.elements.tsumo_multiplier.value,
          tiles: groupedTiles().map((group) => group.map(tileCode).join(' ')).join(', '),
          method: method.value,
          winner: builder.querySelector('#guideScoreWinner').value,
          discarder: builder.querySelector('#guideScoreDiscarder').value,
          closed: builder.querySelector('#guideScoreClosed').checked,
          flowers: Array.from(builder.querySelectorAll('[data-preview-flower]:checked'), (flower) => flower.value),
        }),
      });
      const score = await response.json();
      if (!response.ok) throw new Error(score.message || 'Gagal menghitung poin.');
      if (version !== requestVersion) return;
      const breakdown = score.breakdown.map(({label, points}) => label + ' +' + points).join(', ');
      const payments = Object.entries(score.scores).map(([seat, points]) => 'Kursi ' + seat + ' ' + points).join(', ');
      status.textContent = 'Nilai tangan ' + score.total + (breakdown ? ' (' + breakdown + ')' : '') + '. ' + payments + '.';
    } catch (error) {
      if (version === requestVersion) status.textContent = error.message || 'Gagal menghitung poin.';
    }
  });

  reset();
  return (tile) => {
    tiles[selected] = tile;
    const nextEmpty = tiles.findIndex((value, index) => index > selected && !value);
    if (nextEmpty !== -1) selected = nextEmpty;
    render();
  };
}
