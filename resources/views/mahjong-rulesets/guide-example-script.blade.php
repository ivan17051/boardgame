function setupExampleBuilder(builder, palette, form, insertAtCaret) {
  const caption = builder.querySelector('#guideExampleCaption');
  const insert = builder.querySelector('#guideInsertExample');
  const scoring = builder.querySelector('#guideExampleScoring');
  const calculate = builder.querySelector('#guidePreviewScore');
  const method = builder.querySelector('#guideScoreMethod');
  const status = builder.querySelector('#guideExampleStatus');
  const pointFields = Array.from(form.querySelectorAll('[name^="points["]'));
  let requestVersion = 0;

  const tileInput = setupMahjongTileInput(builder.querySelector('#guideExampleTiles'), ({complete, valid, full}) => {
    requestVersion += 1;
    status.textContent = complete && !valid ? 'Ubin belum sesuai dengan jenis contoh.' : '';
    insert.disabled = !valid;
    calculate.disabled = !complete;
    scoring.hidden = !full;
  });
  builder.addEventListener('toggle', () => {
    if (builder.open) palette.open = true;
  });

  function scoreContext() {
    return {
      method: method.value,
      winner: builder.querySelector('#guideScoreWinner').value,
      discarder: builder.querySelector('#guideScoreDiscarder').value,
      closed: builder.querySelector('#guideScoreClosed').checked,
      flowers: Array.from(builder.querySelectorAll('[data-preview-flower]:checked'), (flower) => flower.value),
    };
  }

  insert.addEventListener('click', () => {
    const example = document.createElement('div');
    example.className = 'guide-example';
    if (!scoring.hidden) example.dataset.guideScore = JSON.stringify(scoreContext());
    if (caption.value.trim()) {
      const text = document.createElement('p');
      text.className = 'example-caption';
      text.textContent = caption.value.trim();
      example.append(text);
    }
    const hand = document.createElement('div');
    hand.className = 'guide-winning-hand';
    tileInput.groupedTiles().forEach((tilesInGroup) => {
      const group = document.createElement('div');
      group.className = 'guide-tiles';
      group.append(...tilesInGroup.map((tile) => tile.cloneNode()));
      hand.append(group);
    });
    example.append(hand);
    insertAtCaret(example.outerHTML + '<p><br></p>');
    builder.open = false;
    tileInput.reset();
    caption.value = '';
  });

  method.addEventListener('change', () => {
    builder.querySelector('#guideScoreDiscarderGroup').hidden = method.value !== 'ron';
  });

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
          tiles: tileInput.codes(),
          ...scoreContext(),
        }),
      });
      const score = await response.json();
      if (!response.ok) throw new Error(score.message || 'Gagal menghitung poin.');
      if (version !== requestVersion) return;
      const payments = Object.entries(score.scores).map(([seat, points]) => 'Kursi ' + seat + ' ' + points).join(', ');
      status.textContent = score.summary + ' ' + payments + '.';
    } catch (error) {
      if (version === requestVersion) status.textContent = error.message || 'Gagal menghitung poin.';
    }
  });

  return (tile) => tileInput.add(tile);
}
