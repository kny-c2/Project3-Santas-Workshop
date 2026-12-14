document.addEventListener("DOMContentLoaded", function () {


    // 1. GAME VARIABLES

    let boardSize = 4;

    let currentBoard = [];

    let startingBoard = [];

    let moves = 0;

    let gameActive = false;

    let hintCount = 0;

    let currentHintIndex = -1;

    let hintTimeout = null;

    let previewActive = false;

    let currentTheme = 0;


    // Available themes.
    const themes = [
        "theme-snowfall",
        "theme-candlelight",
        "theme-starlight"
    ];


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

    const moveDisplay = document.getElementById("move-count");

    const timerDisplay = document.getElementById("game-timer");

    const hintDisplay = document.getElementById("hints-count");

    const pictureTitle = document.getElementById("picture-title");

    const boardSizeLabel = document.getElementById("board-size-label");

    const gameMessage = document.getElementById("game-message");

    const referenceImage = document.getElementById("reference-image");

    const winModal = document.getElementById("win-modal");

    const audio = document.getElementById("background-music");

    const musicButton = document.getElementById("music-toggle");

    const previewButton = document.getElementById("preview-btn");


    // 3. UPDATE GAME STATISTICS

    function updateStats() {

        moveDisplay.textContent = moves;

        hintDisplay.textContent = hintCount;

        timerDisplay.textContent = GameTimer.getFormattedTime();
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

        referenceImage.alt = currentPicture.title;

    }

    // 6. START A NEW PUZZLE

    function newGame() {

        // Read the selected picture and board size.
        updatePicture();

        boardSize = Number(sizeSelect.value);

        // Generate a solvable shuffled board.
        currentBoard = Board.shuffleBoard(
            boardSize,
            Math.max(1000, boardSize * boardSize * 100)
        );

        // Save the starting arrangement for Reset.
        startingBoard = [...currentBoard];

        // Reset game statistics.
        moves = 0;

        hintCount = 0;

        currentHintIndex = -1;

        // Clear any previous hint.
        clearTimeout(hintTimeout);

        // Hide the image preview.
        previewActive = false;

        PuzzleUI.hidePreview();

        previewButton.textContent = "Preview";

        // Update the page.
        boardSizeLabel.textContent = `${boardSize} × ${boardSize}`;

        gameMessage.textContent = "Good luck! Rebuild the Christmas picture.";

        gameMessage.classList.remove("puzzle-complete");

        // Hide the victory popup.
        winModal.classList.add("hidden");

        // Reset and start the timer.
        GameTimer.reset();

        GameTimer.start(function () {

            updateStats();

        });

        gameActive = true;

        updateStats();

        renderBoard();

    }

    // 7. HANDLE TILE MOVEMENT


    function handleTileClick(index) {

        if (!gameActive) {
            return;
        }

        // Check whether the selected tile can move.
        const moved = Board.moveTile(
            currentBoard,
            index,
            boardSize
        );

        // Ignore illegal movements.
        if (!moved) {
            return;
        }

        // Count the successful move.
        moves++;

        // Remove an existing hint.
        currentHintIndex = -1;

        clearTimeout(hintTimeout);

        // Hide preview after a move.
        previewActive = false;

        PuzzleUI.hidePreview();

        previewButton.textContent = "Preview";

        // Redraw the board and update statistics.
        renderBoard();

        updateStats();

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

        // Update the message.
        gameMessage.textContent =
            "Congratulations! You restored the Christmas picture!";

        gameMessage.classList.add("puzzle-complete");

        // Show the final statistics.
        document.getElementById("final-moves").textContent = moves;

        document.getElementById("final-time").textContent =
            GameTimer.getFormattedTime();

        // Display the victory modal.
        winModal.classList.remove("hidden");

    }

    // 9. RESET THE CURRENT PUZZLE


    function resetGame() {

        if (startingBoard.length === 0) {
            return;
        }

        // Restore the original shuffled arrangement.
        currentBoard = [...startingBoard];

        // Reset statistics.
        moves = 0;

        currentHintIndex = -1;

        clearTimeout(hintTimeout);

        previewActive = false;

        PuzzleUI.hidePreview();

        previewButton.textContent = "Preview";

        // Restart the timer.
        GameTimer.reset();

        GameTimer.start(function () {

            updateStats();

        });

        gameActive = true;

        // Reset the message.
        gameMessage.textContent = "Puzzle reset. Give it another try!";

        gameMessage.classList.remove("puzzle-complete");

        winModal.classList.add("hidden");

        renderBoard();

        updateStats();

    }


    // 10. GIVE THE PLAYER A HINT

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


    function showHint() {

        if (!gameActive) {
            return;
        }

        currentHintIndex = getBestHint();

        if (currentHintIndex === -1) {
            return;
        }

        hintCount++;

        renderBoard();

        updateStats();

        gameMessage.textContent =
            "Look for the highlighted tile!";

        // Remove the highlight after a short time.
        clearTimeout(hintTimeout);

        hintTimeout = setTimeout(function () {

            currentHintIndex = -1;

            renderBoard();

        }, 2000);

    }


    // 11. TOGGLE THE IMAGE PREVIEW

    function togglePreview() {

        if (!gameActive) {
            return;
        }

        previewActive = PuzzleUI.togglePreview();

        previewButton.textContent = previewActive
            ? "Hide Preview"
            : "Preview";

    }


    // 12. CHANGE THE GAME THEME

    function toggleTheme() {

        document.body.classList.remove(
            ...themes
        );

        currentTheme++;

        if (currentTheme >= themes.length) {

            currentTheme = 0;
        }

        document.body.classList.add(
            themes[currentTheme]
        );

    }


    // 13. TOGGLE BACKGROUND MUSIC


    function toggleMusic() {

        if (audio.paused) {

            audio.play().then(function () {

                musicButton.textContent = "♫ Music: On";

            }).catch(function () {

                gameMessage.textContent =
                    "Music could not start. Check that the audio file exists.";

            });

        } else {

            audio.pause();

            musicButton.textContent = "♫ Music: Off";

        }

    }


    // 14. HANDLE KEYBOARD MOVEMENT

    function handleArrowKey(key) {

        if (!gameActive) {
            return;
        }

        const emptyIndex = Board.findEmptyTile(currentBoard);

        let targetIndex = -1;


        // Determine which tile should move into the empty space.
        switch (key) {

            case "ArrowUp":

                // Move the empty space upward.
                targetIndex = emptyIndex + boardSize;

                break;


            case "ArrowDown":

                // Move the empty space downward.
                targetIndex = emptyIndex - boardSize;

                break;


            case "ArrowLeft":

                // Move the empty space left.
                targetIndex = emptyIndex + 1;

                break;


            case "ArrowRight":

                // Move the empty space right.
                targetIndex = emptyIndex - 1;

                break;

        }


        // Make sure the target is a legal move.
        if (
            targetIndex >= 0 &&
            targetIndex < currentBoard.length &&
            Board.isValidMove(currentBoard, targetIndex, boardSize)
        ) {

            handleTileClick(targetIndex);
        }

    }

    // 15. CLOSE THE VICTORY


    function closeWinModal() {

        winModal.classList.add("hidden");

    }


    // 16. CONNECT ALL GAME CONTROLS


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


    // 17. START THE FIRST GAME

    newGame();

});
