function setupMahjongTileInput(root, onChange) {
  const type = root.querySelector('select');
  const slots = root.querySelector('[data-tile-slots]');
  let groups;
  let tiles;
  let selected;

  function validExample() {
    if (groups.length > 1 || type.selectedOptions[0].hasAttribute('data-existing')) return true;
    const codes = tiles.map(tileCode);
    if (!type.selectedOptions[0].hasAttribute('data-sequence')) {
      return codes.every((code) => code === codes[0]);
    }

    codes.sort();
    return codes.every((code, index) => /^[1-9][mps]$/.test(code)
      && code[1] === codes[0][1] && Number(code[0]) === Number(codes[0][0]) + index);
  }

  function render() {
    const complete = tiles.every(Boolean);
    onChange({ complete, valid: complete && validExample(), full: groups.length === 5 || groups.length === 7 });
    slots.replaceChildren();

    let index = 0;
    groups.forEach((size, groupIndex) => {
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
      const set = document.createElement('div');
      set.append(group);
      if (size >= 3 && groups.length === 5) {
        const resize = document.createElement('button');
        resize.type = 'button';
        resize.className = 'btn btn-sm btn-link p-1';
        resize.dataset.resizeGroup = groupIndex;
        resize.textContent = size === 3 ? 'Jadikan Kong' : 'Jadikan 3 ubin';
        set.append(resize);
      }
      slots.append(set);
    });
  }

  function reset() {
    groups = type.value.split(',').map(Number);
    tiles = Array(groups.reduce((sum, size) => sum + size, 0)).fill(null);
    selected = 0;
    render();
  }

  type.addEventListener('change', reset);
  slots.addEventListener('click', (event) => {
    const resize = event.target.closest('[data-resize-group]');
    if (resize) {
      const group = Number(resize.dataset.resizeGroup);
      const offset = groups.slice(0, group + 1).reduce((sum, size) => sum + size, 0);
      if (groups[group] === 3) {
        tiles.splice(offset, 0, null);
        groups[group] = 4;
        selected = offset;
      } else {
        tiles.splice(offset - 1, 1);
        groups[group] = 3;
        selected = offset - 2;
      }
      render();
      slots.querySelector('[data-resize-group="' + group + '"]').focus();
      return;
    }
    const button = event.target.closest('[data-slot]');
    if (!button) return;
    selected = Number(button.dataset.slot);
    render();
    slots.querySelector('[data-slot="' + selected + '"]').focus();
  });

  root.querySelectorAll('[data-move]').forEach((button) => {
    button.addEventListener('click', () => {
      const target = selected + Number(button.dataset.move);
      if (target < 0 || target >= tiles.length) return;
      [tiles[selected], tiles[target]] = [tiles[target], tiles[selected]];
      selected = target;
      render();
    });
  });

  root.querySelector('[data-remove-tile]').addEventListener('click', () => {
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

  function tileCode(tile) {
    return tile.dataset.tileCode;
  }

  reset();
  return {
    resetPreset() {
      type.querySelector('[data-existing]')?.remove();
      type.selectedIndex = 0;
      reset();
    },
    load(existing) {
      type.querySelector('[data-existing]')?.remove();
      const option = new Option('Susunan tersimpan', existing.map((group) => group.length).join(', '));
      option.dataset.existing = '';
      type.prepend(option);
      option.selected = true;
      groups = existing.map((group) => group.length);
      tiles = existing.flat();
      selected = 0;
      render();
    },
    groupedTiles,
    codes: () => groupedTiles().map((group) => group.map(tileCode).join(' ')).join(', '),
    add(tile) {
      tiles[selected] = tile;
      const nextEmpty = tiles.findIndex((value, index) => index > selected && !value);
      selected = nextEmpty === -1 ? tiles.findIndex((value) => !value) : nextEmpty;
      if (selected === -1) selected = tiles.length - 1;
      render();
    },
  };
}
