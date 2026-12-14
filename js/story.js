// story.js: the story page. Uses getStory() from api.js. Login required.
// Every finished puzzle unlocks the next chapter (6 total). The page picks up where you left off.
// Locked chapters can still be clicked: the server refuses them, and your progress stays the same.

const TOTAL_CHAPTERS = 6;
let highestUnlocked = 1;

// Draw the row of chapter buttons
function drawChapterButtons(current) {
  const list = document.getElementById('chapter-list');
  list.replaceChildren();
  for (let n = 1; n <= TOTAL_CHAPTERS; n++) {
    const li = document.createElement('li');
    const button = document.createElement('button');
    button.type = 'button';
    const locked = n > highestUnlocked;
    button.textContent = 'Chapter ' + n + (locked ? ' (locked)' : '');
    if (locked) {
      button.className = 'locked';
    }
    if (n === current) {
      button.setAttribute('aria-current', 'true');
    }
    button.addEventListener('click', function () {
      showChapter(n);
    });
    li.appendChild(button);
    list.appendChild(li);
  }
  document.getElementById('progress').textContent =
    highestUnlocked + ' of ' + TOTAL_CHAPTERS + ' chapters unlocked. Finish a puzzle to light the next lantern.';
}

// Ask the server for one chapter and show it
async function showChapter(n) {
  const result = await getStory(n);
  if (!result.ok) {
    // e.g. 403 "Finish more puzzles to unlock this chapter". Nothing on the page changes.
    showStatus(result.offline ? 'Server unavailable. Try again in a moment.' : result.error, 'error');
    return;
  }
  showStatus('');
  highestUnlocked = result.highest_unlocked;
  document.getElementById('chapter-title').textContent =
    'Chapter ' + result.chapter.chapter_no + ': ' + result.chapter.title;
  document.getElementById('chapter-body').textContent = result.chapter.body;
  drawChapterButtons(n);
}

async function loadStory() {
  const me = await setupPage(true);
  if (!me) {
    return;
  }
  highestUnlocked = me.story.highest_unlocked;
  showChapter(me.story.last_read);                 // resume where they left off
}

loadStory();
