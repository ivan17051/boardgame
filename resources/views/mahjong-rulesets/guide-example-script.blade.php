function setupExampleBuilder(builder, form, saveExample, previewGuide) {
  const points = builder.querySelector('#guideExamplePoints');
  const caption = builder.querySelector('#guideExampleCaption');
  const insert = builder.querySelector('#guideInsertExample');
  const scoring = builder.querySelector('#guideExampleScoring');
  const calculate = builder.querySelector('#guidePreviewScore');
  const method = builder.querySelector('#guideScoreMethod');
  const scoreEnabled = builder.querySelector('#guideEnableScore');
  const winner = builder.querySelector('#guideScoreWinner');
  const discarder = builder.querySelector('#guideScoreDiscarder');
  const closed = builder.querySelector('#guideScoreClosed');
  const flowers = Array.from(builder.querySelectorAll('[data-preview-flower]'));
  const status = builder.querySelector('#guideExampleStatus');
  const pointFields = Array.from(form.querySelectorAll('[name^="points["]'));
  let requestVersion = 0;

  const tileInput = setupMahjongTileInput(builder.querySelector('#guideExampleTiles'), ({complete, valid, full}) => {
    requestVersion += 1;
    status.textContent = complete && !valid ? 'Ubin belum sesuai dengan jenis contoh.' : '';
    insert.disabled = !valid;
    calculate.disabled = !complete;
    scoring.hidden = !full;
    scoreEnabled.disabled = !full;
  });
  function scoreContext() {
    return {
      method: method.value,
      winner: winner.value,
      discarder: discarder.value,
      closed: closed.checked,
      flowers: flowers.filter((flower) => flower.checked).map((flower) => flower.value),
    };
  }

  function arrangement(score) {
    return {
      caption: caption.value.trim(),
      groups: tileInput.groupedTiles().map((group) => group.map((tile) => tile.dataset.mahjongTile)),
      points: points.value === '' ? null : points.valueAsNumber,
      score,
    };
  }

  insert.addEventListener('click', () => {
    if (!points.reportValidity()) return;
    saveExample(arrangement(!scoring.hidden && scoreEnabled.checked ? scoreContext() : null));
  });

  function showDiscarder() {
    builder.querySelector('#guideScoreDiscarderGroup').hidden = method.value !== 'ron';
  }

  function setContext(context) {
    scoreEnabled.checked = Boolean(context);
    method.value = context?.method || 'tsumo';
    winner.value = context?.winner || '1';
    discarder.value = context?.discarder || '2';
    closed.checked = Boolean(context?.closed);
    flowers.forEach((flower) => {
      flower.checked = (context?.flowers || []).map(String).includes(flower.value);
    });
    showDiscarder();
  }

  method.addEventListener('change', showDiscarder);

  form.addEventListener('input', (event) => {
    if (builder.contains(event.target) || pointFields.includes(event.target)
        || event.target.name.endsWith('_multiplier')) {
      requestVersion += 1;
      status.textContent = '';
    }
  });

  calculate.addEventListener('click', async () => {
    if (!points.reportValidity()) return;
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
          guide: previewGuide(arrangement(null)),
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

  return {
    add: tileInput.add,
    load(example, images) {
      caption.value = example.caption || '';
      points.value = example.points ?? '';
      setContext(example.score);
      tileInput.load(example.groups.map((group) => group.map((tile) => images.get(tile))));
    },
    reset() {
      caption.value = '';
      points.value = '';
      setContext(null);
      tileInput.resetPreset();
    },
  };
}
