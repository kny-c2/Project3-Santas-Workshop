// extras.js: the gifts + charms panel on the game page (Kenny).
// Fills the empty <aside id="extras"></aside> on Devin's index.html.
// Devin's game.js calls refreshExtras() after a puzzle is solved.
// Needs api.js loaded first. Every function here is ours.

// Make an element with plain text inside (textContent never runs as HTML)
function makeEl(tag, text, className) {
  const el = document.createElement(tag);
  if (text !== undefined) {
    el.textContent = text;
  }
  if (className) {
    el.className = className;
  }
  return el;
}

// Spend a Starlight Charm on the game in progress: +1 hint
async function useCharm() {
  const message = document.getElementById('charm-status');
  if (currentSessionId === null) {                 // set by newPuzzle() in api.js
    message.textContent = 'Start a puzzle first, then use a charm on it.';
    return;
  }
  const result = await useAssist(currentSessionId, 'charm');
  if (result.ok) {
    document.getElementById('charm-count').textContent = result.charms;
    message.textContent = 'Charm used: +1 hint on this puzzle. Hints left: ' + result.remaining.hints + '.';
    document.dispatchEvent(new CustomEvent('charm-used', { detail: result }));   // tells the game page to update its hint count
  } else {
    message.textContent = result.offline ? 'Server unavailable. Try again in a moment.' : result.error;
  }
}

// Build (or rebuild) the whole panel from the server's latest info
async function refreshExtras() {
  const panel = document.getElementById('extras');
  if (!panel) {
    return;
  }
  const me = await getMe();
  if (!me.ok) {
    panel.replaceChildren();
    return;
  }

  panel.replaceChildren();
  panel.setAttribute('aria-labelledby', 'extras-title');
  const title = makeEl('h2', 'Your rewards');
  title.id = 'extras-title';
  panel.appendChild(title);

  // ---- Starlight Charms ----
  const charmLine = makeEl('p', '', 'charm-count');
  charmLine.append('Starlight Charms: ');
  const count = makeEl('strong', String(me.charms));
  count.id = 'charm-count';
  charmLine.appendChild(count);
  panel.appendChild(charmLine);
  panel.appendChild(makeEl('p', 'Earn 1 by finishing a puzzle with no hints, previews, or charms.', 'gift-desc'));

  const charmButton = makeEl('button', 'Use a charm (+1 hint)');
  charmButton.type = 'button';
  charmButton.addEventListener('click', useCharm);
  panel.appendChild(charmButton);

  const charmStatus = makeEl('p', '', 'status');
  charmStatus.id = 'charm-status';
  charmStatus.setAttribute('role', 'status');
  panel.appendChild(charmStatus);

  // ---- Gifts ----
  const earnedCount = me.gifts.filter(function (g) { return g.earned; }).length;
  panel.appendChild(makeEl('h3', 'Gifts (' + earnedCount + ' of ' + me.gifts.length + ')'));
  const list = makeEl('ul', undefined, 'gift-list');
  for (const gift of me.gifts) {
    const li = makeEl('li', undefined, gift.earned ? 'earned' : '');
    li.appendChild(makeEl('span', gift.name, 'gift-name'));
    li.appendChild(makeEl('span', gift.earned ? 'Earned' : 'Not yet', 'gift-state'));
    li.appendChild(makeEl('span', gift.description, 'gift-desc'));
    list.appendChild(li);
  }
  panel.appendChild(list);

  // ---- Story ----
  const storyLine = makeEl('p');
  const link = makeEl('a', 'Read the story');
  link.href = 'story.html';
  storyLine.appendChild(link);
  storyLine.append(' (' + me.story.highest_unlocked + ' of 6 chapters unlocked)');
  panel.appendChild(storyLine);

  // ---- Level look ----
  document.body.classList.remove('theme-snowfall', 'theme-candlelight', 'theme-starlight');
  document.body.classList.add('theme-' + me.theme);
}

// Build the panel when the page loads
document.addEventListener('DOMContentLoaded', refreshExtras);
