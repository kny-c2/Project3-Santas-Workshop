// main.js: runs the game page (Devin's game, connected to Kenny's back end).
//
// How it talks to the server (all through Kenny's api.js):
//   newPuzzle()    -> the server makes the scrambled board for your level (Reset asks for the same one)
//   useAssist()    -> asked BEFORE a hint or preview is shown; the server counts them
//   completeGame() -> sends the move list when you win; the server replays it and saves the win
// If the server can't be reached, the page says so and lets you play an unsaved practice board.

document.addEventListener("DOMContentLoaded", async function () {


    // 1. GAME VARIABLES

    let boardSize = 4;

    let currentBoard = [];

    let moves = 0;

    let moveList = [];            // tile number of every move, in order (sent to the server on a win)

    let gameActive = false;

    let busy = false;             // true while waiting for the server, so double-clicks do nothing

    let sessionId = null;         // this game's ID from the server (null = unsaved practice board)

    let puzzleId = null;          // this puzzle's ID (Reset asks for the same puzzle again)

    let level = 2;

    let hintsLeft = 0;

    let previewsLeft = 0;

    let currentHintIndex = -1;

    let hintTimeout = null;

    let previewActive = false;

    let me = null;                // the logged-in player's info from getMe()

    let pendingWin = null;        // a win the server couldn't save yet (for "Try saving again")


    // Level names shown next to the level number
    const levelNames = { 1: "Snowflake", 2: "Candle", 3: "Star", 4: "Silent Night" };

    // The music speeds up and gets louder at higher levels
    const musicSpeed = { 1: 1.0, 2: 1.0, 3: 1.08, 4: 1.16 };


    // Available Christmas pictures.
    const pictures = {

        moonlit_village: {
            title: "Moonlit Village",
            image: "images/moonlit-village.jpg"
        },

        candlelit_window: {
            title: "Candlelit Window",
            image: "images/candlelit-window.jpg"
        },

        frosted_pines: {
            title: "Frosted Pines",
            image: "images/frosted-pines.jpg"
        }

    };


    let currentPicture = pictures.moonlit_village;


    // 2. GET PAGE ELEMENTS

    const pictureSelect = document.getElementById("picture-select");

    const sizeSelect = document.getElementById("size-select");

    const levelDisplay = document.getElementById("player-level");

    const moveDisplay = document.getElementById("move-count");

    const timerDisplay = document.getElementById("game-timer");

    const hintDisplay = document.getElementById("hints-count");

    const pictureTitle = document.getElementById("picture-title");

    const boardSizeLabel = document.getElementById("board-size-label");

    const gameMessage = document.getElementById("game-message");

    const referenceImage = document.getElementById("reference-image");

    const winModal = document.getElementById("win-modal");

    const winRewards = document.getElementById("win-rewards");

    const saveStatus = document.getElementById("save-status");

    const retryButton = document.getElementById("retry-save-btn");

    const audio = document.getElementById("background-music");

    const musicButton = document.getElementById("music-toggle");

    const themeButton = document.getElementById("theme-toggle");

    const previewButton = document.getElementById("preview-btn");


    // 3. UPDATE GAME STATISTICS

    function updateStats() {

        moveDisplay.textContent = moves;

        hintDisplay.textContent = sessionId === null ? "–" : hintsLeft;

        levelDisplay.textContent = sessionId === null ? "–" : level + " · " + levelNames[level];

        timerDisplay.textContent = GameTimer.getFormattedTime();
    }


    // Show a message in the status line (role="status", so screen readers read it out)
    function say(message) {

        gameMessage.textContent = message;

    }


    // 4. DISPLAY THE PUZZLE

    function renderBoard() {

        PuzzleUI.render(
            currentBoard,
            boardSize,
            currentPicture.image,
            handleTileClick,
            currentHintIndex
        );

    }


    // 5. UPDATE PICTURE INFORMATION

    function updatePicture() {

        currentPicture = pictures[pictureSelect.value];

        pictureTitle.textContent = currentPicture.title;

        referenceImage.src = currentPicture.image;

        referenceImage.alt = "Completed " + currentPicture.title + " picture";

    }


    // Level look (snowfall / candlelight / starlight) comes from the server, based on your level
    function applyLevelLook(theme) {

        document.body.classList.remove("theme-snowfall", "theme-candlelight", "theme-starlight");

        document.body.classList.add("theme-" + theme);

    }


    function applyMusicLevel() {

        audio.playbackRate = musicSpeed[level] || 1.0;

        audio.volume = Math.min(1, 0.45 + level * 0.12);

    }


    // Clear hint, preview, and the win popup (used by New Puzzle and Reset)
    function clearExtras() {

        currentHintIndex = -1;

        clearTimeout(hintTimeout);

        previewActive = false;

        PuzzleUI.hidePreview();

        previewButton.textContent = "👁 Preview";

        winModal.classList.add("hidden");

        gameMessage.classList.remove("puzzle-complete");

    }


    // Start the board + timer once the tiles are known
    function startBoard(tiles, message) {

        currentBoard = tiles.slice();

        moves = 0;

        moveList = [];

        clearExtras();

        boardSizeLabel.textContent = `${boardSize} × ${boardSize}`;

        GameTimer.reset();

        GameTimer.start(function () {

            updateStats();

        });

        gameActive = true;

        say(message);

        updateStats();

        renderBoard();

    }


    // 6. START A NEW PUZZLE (or Reset the same one)
    // reset = true asks the server for the same puzzle again (same board, fresh game)

    async function loadPuzzle(reset) {

        if (busy) {
            return;
        }

        busy = true;

        updatePicture();

        boardSize = Number(sizeSelect.value);

        say(reset ? "Resetting the puzzle..." : "Getting a new puzzle from the workshop...");

        // Remember the player's picture and size choices (no need to wait for it)
        if (me) {
            savePreferences({
                theme_mode: document.body.classList.contains("day") ? "day" : "night",
                picture_set: pictureSelect.value,
                board_size: boardSize
            });
        }

        const result = await newPuzzle(boardSize, pictureSelect.value, reset ? puzzleId : undefined);

        busy = false;

        if (result.ok) {

            sessionId = result.session_id;

            puzzleId = result.puzzle.puzzle_id;

            level = result.puzzle.level;

            hintsLeft = result.allowance.hints;

            previewsLeft = result.allowance.previews;

            applyMusicLevel();

            startBoard(
                result.puzzle.tiles,
                reset
                    ? "Puzzle reset: same board, moves and timer cleared."
                    : `Level ${level} (${levelNames[level]}). Hints: ${hintsLeft}, previews: ${previewsLeft}. Good luck!`
            );

            return;
        }

        if (result.offline) {

            // Visit-only fallback: a practice board made in the browser. Nothing about it is saved.
            sessionId = null;

            puzzleId = null;

            startBoard(
                Board.shuffleBoard(boardSize, boardSize * boardSize * 20),
                "Server unavailable: this is a practice board, and it will NOT be saved. Click New Puzzle to try the server again."
            );

            return;
        }

        if (result.code === "not_logged_in") {
            location.href = "login.html";
            return;
        }

        say("Couldn't start a puzzle: " + result.error);

    }


    function newGame() {

        loadPuzzle(false);

    }


    function resetGame() {

        // Practice board or a finished game: there's nothing to reset, so start a new puzzle
        if (sessionId === null || puzzleId === null) {
            loadPuzzle(false);
            return;
        }

        loadPuzzle(true);

    }


    // 7. HANDLE TILE MOVEMENT


    function handleTileClick(index) {

        if (!gameActive) {
            return;
        }

        // Remember which tile this is before it moves (the server needs tile numbers)
        const tileNumber = currentBoard[index];

        // Check whether the selected tile can move.
        const moved = Board.moveTile(
            currentBoard,
            index,
            boardSize
        );

        // Ignore illegal movements.
        if (!moved) {
            say(`Tile ${tileNumber} can't move: it isn't next to the empty space.`);
            return;
        }

        // Count the successful move and record it.
        moves++;

        moveList.push(tileNumber);

        // Remove an existing hint.
        currentHintIndex = -1;

        clearTimeout(hintTimeout);

        // Hide preview after a move.
        previewActive = false;

        PuzzleUI.hidePreview();

        previewButton.textContent = "👁 Preview";

        // Redraw the board and update statistics.
        renderBoard();

        updateStats();

        say(`Moved tile ${tileNumber}. Moves: ${moves}.`);

        // Check whether the puzzle has been solved.
        checkWin();

    }


    // 8. CHECK WHETHER THE PLAYER WON


    function checkWin() {

        if (!Board.isSolved(currentBoard, boardSize)) {
            return;
        }

        // Stop the game and timer.
        gameActive = false;

        GameTimer.stop();

        gameMessage.classList.add("puzzle-complete");

        // Show the final statistics.
        document.getElementById("final-moves").textContent = moves;

        document.getElementById("final-time").textContent =
            GameTimer.getFormattedTime();

        winRewards.replaceChildren();

        retryButton.hidden = true;

        playWinChime();

        // Display the victory modal.
        winModal.classList.remove("hidden");

        if (sessionId === null) {
            saveStatus.textContent = "Practice board: this result was not saved.";
            say("Solved! This practice result was not saved.");
            return;
        }

        pendingWin = { sessionId: sessionId, moves: moveList.slice(), seconds: GameTimer.getSeconds() };

        saveWin();

    }


    // Send the win to the server. complete.php replays the moves before it saves anything.
    async function saveWin() {

        if (pendingWin === null) {
            return;
        }

        saveStatus.textContent = "Saving your win...";

        retryButton.hidden = true;

        const result = await completeGame(pendingWin.sessionId, pendingWin.moves, pendingWin.seconds);

        if (result.ok) {

            pendingWin = null;

            sessionId = null;          // this game is finished

            puzzleId = null;

            saveStatus.textContent = "Saved to your record.";

            showRewards(result);

            if (typeof refreshExtras === "function") {
                refreshExtras();       // Kenny's rewards panel
            }

            return;
        }

        if (result.offline) {

            // Nothing was saved. Keep the result for this visit only, and offer to try again.
            saveStatus.textContent =
                "NOT saved: the server is unavailable. This result is only kept for this visit.";

            say("Solved, but not saved yet. Click Try saving again once you're back online.");

            retryButton.hidden = false;

            return;
        }

        pendingWin = null;

        saveStatus.textContent = "Not saved: " + result.error;

        say("Solved, but the server didn't save it: " + result.error);

    }


    function addRewardLine(text) {

        const p = document.createElement("p");

        p.textContent = text;

        winRewards.appendChild(p);

    }


    // Show what the server decided: score, level change, gifts, charm, story chapter
    function showRewards(result) {

        addRewardLine(`Score: ${result.result.score} (moves ÷ par, lower is better)`);

        const oldLevel = result.level.old;

        const newLevel = result.level.new;

        if (newLevel > oldLevel) {
            addRewardLine(`Level up! Next puzzle: Level ${newLevel} (${levelNames[newLevel]}).`);
        } else if (newLevel < oldLevel) {
            addRewardLine(`Next puzzle eases off to Level ${newLevel} (${levelNames[newLevel]}).`);
        } else {
            addRewardLine(`You stay at Level ${newLevel} (${levelNames[newLevel]}).`);
        }

        for (const gift of result.rewards.gifts) {
            addRewardLine(`New gift: ${gift.name}`);
        }

        if (result.rewards.charm_earned) {
            addRewardLine(`+1 Starlight Charm (you have ${result.rewards.charms}).`);
        }

        if (result.rewards.chapter_unlocked) {
            addRewardLine(`Story chapter ${result.rewards.chapter_unlocked} unlocked.`);
        }

        level = newLevel;

        applyLevelLook(result.theme);

        applyMusicLevel();

        say(`Solved in ${result.result.moves} moves and saved!`);

        levelDisplay.textContent = level + " · " + levelNames[level];

    }


    // A short three-note chime when you win (made in the browser, no sound file needed)
    function playWinChime() {

        try {

            const context = new (window.AudioContext || window.webkitAudioContext)();

            [523.25, 659.25, 783.99].forEach(function (frequency, i) {

                const oscillator = context.createOscillator();

                const gain = context.createGain();

                oscillator.frequency.value = frequency;

                oscillator.connect(gain);

                gain.connect(context.destination);

                const start = context.currentTime + i * 0.18;

                gain.gain.setValueAtTime(0.18, start);

                gain.gain.exponentialRampToValueAtTime(0.001, start + 0.5);

                oscillator.start(start);

                oscillator.stop(start + 0.5);

            });

        } catch (err) {
            // No sound support: the game still works
        }

    }


    // 9. GIVE THE PLAYER A HINT

    function getBestHint() {

        const movableTiles = Board.getMovableTiles(
            currentBoard,
            boardSize
        );

        let bestIndex = -1;

        let lowestDistance = Infinity;


        // Calculate the total Manhattan distance.
        function calculateDistance(board) {

            let totalDistance = 0;

            board.forEach(function (tile, index) {

                if (tile === 0) {
                    return;
                }

                const currentRow = Math.floor(index / boardSize);

                const currentColumn = index % boardSize;

                const goalIndex = tile - 1;

                const goalRow = Math.floor(goalIndex / boardSize);

                const goalColumn = goalIndex % boardSize;

                totalDistance +=
                    Math.abs(currentRow - goalRow) +
                    Math.abs(currentColumn - goalColumn);

            });

            return totalDistance;
        }


        // Check each possible move.
        movableTiles.forEach(function (index) {

            const testBoard = [...currentBoard];

            Board.moveTile(testBoard, index, boardSize);

            const distance = calculateDistance(testBoard);

            if (distance < lowestDistance) {

                lowestDistance = distance;

                bestIndex = index;
            }

        });

        return bestIndex;

    }


    async function showHint() {

        if (!gameActive || busy) {
            return;
        }

        // Ask the server first: it counts hints, so the browser can't give itself extra ones
        if (sessionId !== null) {

            busy = true;

            const result = await useAssist(sessionId, "hint");

            busy = false;

            if (!result.ok) {
                say(result.offline ? "Server unavailable: no hint right now." : result.error);
                return;
            }

            hintsLeft = result.remaining.hints;
        }

        currentHintIndex = getBestHint();

        if (currentHintIndex === -1) {
            return;
        }

        renderBoard();

        updateStats();

        say(`Hint: move tile ${currentBoard[currentHintIndex]}. Hints left: ${sessionId === null ? "practice" : hintsLeft}.`);

        // Remove the highlight after a short time.
        clearTimeout(hintTimeout);

        hintTimeout = setTimeout(function () {

            currentHintIndex = -1;

            renderBoard();

        }, 2000);

    }


    // 10. TOGGLE THE IMAGE PREVIEW

    async function togglePreview() {

        if (!gameActive || busy) {
            return;
        }

        // Turning the preview ON uses one of your previews (the server counts them)
        if (!previewActive && sessionId !== null) {

            busy = true;

            const result = await useAssist(sessionId, "preview");

            busy = false;

            if (!result.ok) {
                say(result.offline ? "Server unavailable: no preview right now." : result.error);
                return;
            }

            previewsLeft = result.remaining.previews;

            say(`Preview on. Previews left: ${previewsLeft}.`);
        }

        previewActive = PuzzleUI.togglePreview();

        previewButton.textContent = previewActive
            ? "👁 Hide Preview"
            : "👁 Preview";

    }


    // 11. DAY / NIGHT MODE (saved to your preferences)

    function toggleTheme() {

        const isDay = document.body.classList.toggle("day");

        themeButton.textContent = isDay ? "☾" : "☀";

        themeButton.setAttribute("aria-label", isDay ? "Switch to night mode" : "Switch to day mode");

        say(isDay ? "Day mode on." : "Night mode on.");

        if (me) {
            savePreferences({
                theme_mode: isDay ? "day" : "night",
                picture_set: pictureSelect.value,
                board_size: Number(sizeSelect.value)
            });
        }

    }


    // 12. TOGGLE BACKGROUND MUSIC (only ever starts from a click, never on its own)


    function toggleMusic() {

        if (audio.paused) {

            applyMusicLevel();

            audio.play().then(function () {

                musicButton.setAttribute("aria-label", "Turn music off");

                musicButton.classList.add("music-on");

                say("Music on.");

            }).catch(function () {

                say("Music could not start. Check that the audio file exists.");

            });

        } else {

            audio.pause();

            musicButton.setAttribute("aria-label", "Turn music on");

            musicButton.classList.remove("music-on");

            say("Music off.");

        }

    }


    // 13. HANDLE KEYBOARD MOVEMENT

    function handleArrowKey(key) {

        if (!gameActive) {
            return;
        }

        const emptyIndex = Board.findEmptyTile(currentBoard);

        const emptyColumn = emptyIndex % boardSize;

        let targetIndex = -1;


        // Arrow = the direction a tile slides into the empty space.
        switch (key) {

            case "ArrowUp":

                // The tile below the empty space slides up.
                targetIndex = emptyIndex + boardSize;

                break;


            case "ArrowDown":

                // The tile above the empty space slides down.
                targetIndex = emptyIndex - boardSize;

                break;


            case "ArrowLeft":

                // The tile to the right slides left (never wraps to the next row).
                targetIndex = emptyColumn < boardSize - 1 ? emptyIndex + 1 : -1;

                break;


            case "ArrowRight":

                // The tile to the left slides right (never wraps to the previous row).
                targetIndex = emptyColumn > 0 ? emptyIndex - 1 : -1;

                break;

        }


        // Make sure the target is a legal move.
        if (
            targetIndex >= 0 &&
            targetIndex < currentBoard.length &&
            Board.isValidMove(currentBoard, targetIndex, boardSize)
        ) {

            handleTileClick(targetIndex);

        } else {

            say("No tile can slide that way.");

        }

    }


    // 14. CLOSE THE VICTORY POPUP


    function closeWinModal() {

        winModal.classList.add("hidden");

    }


    // 15. CONNECT ALL GAME CONTROLS


    GameControls.bind({

        onNewGame: newGame,

        onReset: resetGame,

        onHint: showHint,

        onPreview: togglePreview,

        onThemeToggle: toggleTheme,

        onMusicToggle: toggleMusic,

        onArrowKey: handleArrowKey,

        onCloseWin: closeWinModal

    });

    retryButton.addEventListener("click", saveWin);

    // Spending a Starlight Charm (Kenny's rewards panel) gives this puzzle one more hint
    document.addEventListener("charm-used", function (event) {

        hintsLeft = event.detail.remaining.hints;

        updateStats();

    });


    // 16. LOG IN CHECK, SAVED SETTINGS, THEN THE FIRST GAME

    // setupPage (Kenny's common.js) applies day/night + your level look and wires Log out.
    me = await setupPage(false);

    if (me) {

        pictureSelect.value = me.preferences.picture_set;

        sizeSelect.value = String(me.preferences.board_size);

        if (me.preferences.theme_mode === "day") {
            themeButton.textContent = "☾";
            themeButton.setAttribute("aria-label", "Switch to night mode");
        }

    } else {

        // Not logged in -> login page. Server down -> stay and offer a practice board.
        const check = await getMe();

        if (!check.offline) {
            location.href = "login.html";
            return;
        }

    }

    newGame();

});
