window.PuzzleUI = (function () {

    // 1. DISPLAY THE PUZZLE

    function render(board, size, imagePath, onTileClick, hintIndex = -1) {

        const puzzleBoard = document.getElementById("puzzle-board");

        // Clear the previous board.
        puzzleBoard.innerHTML = "";

        // Tell CSS how many rows and columns to display.
        puzzleBoard.style.setProperty("--board-size", size);

        // Store the picture for the preview overlay.
        puzzleBoard.style.setProperty(
            "--preview-image",
            `url("${imagePath}")`
        );


        // 2. CREATE EACH TILE

        board.forEach(function (tile, index) {

            // The value 0 represents the empty space.
            if (tile === 0) {

                const emptyTile = document.createElement("div");

                emptyTile.className = "puzzle-tile empty-tile";

                emptyTile.setAttribute("aria-label", "Empty space");

                puzzleBoard.appendChild(emptyTile);

                return;
            }


            // Create a button for every numbered tile.
            const tileElement = document.createElement("button");

            tileElement.type = "button";

            tileElement.className = "puzzle-tile";

            tileElement.textContent = "";

            tileElement.setAttribute(
                "aria-label",
                `Tile ${tile}. Select to move it.`
            );


            // 3. CALCULATE IMAGE POSITION

            // Find the tile's original row and column.
            const originalIndex = tile - 1;

            const originalRow = Math.floor(originalIndex / size);

            const originalColumn = originalIndex % size;

            // Calculate where this section belongs in the image.
            const horizontalPosition =
                (originalColumn / (size - 1)) * 100;

            const verticalPosition =
                (originalRow / (size - 1)) * 100;


            // Every tile uses the same original picture.
            tileElement.style.backgroundImage = `url("${imagePath}")`;

            // Scale the picture so each tile displays one section.
            tileElement.style.backgroundSize =
                `${size * 100}% ${size * 100}%`;

            // Move the background to the correct image section.
            tileElement.style.backgroundPosition =
                `${horizontalPosition}% ${verticalPosition}%`;


            // 4. CHECK WHETHER THE TILE CAN MOVE

            const canMove = Board.isValidMove(board, index, size);

            if (canMove) {

                tileElement.classList.add("movable-tile");

            } else {

                tileElement.disabled = true;

            }


            // Highlight a tile when the player requests a hint.
            if (index === hintIndex) {

                tileElement.classList.add("hint-tile");
            }

            // 5. HANDLE TILE CLICKS

            tileElement.addEventListener("click", function () {

                if (typeof onTileClick === "function") {

                    onTileClick(index);
                }

            });


            // Add the tile to the board.
            puzzleBoard.appendChild(tileElement);

        });

    }

    // 6. SHOW OR HIDE THE IMAGE PREVIEW

    function togglePreview() {

        const puzzleBoard = document.getElementById("puzzle-board");

        puzzleBoard.classList.toggle("preview-mode");

        return puzzleBoard.classList.contains("preview-mode");
    }

    // 7. CLEAR THE PREVIEW

    function hidePreview() {

        const puzzleBoard = document.getElementById("puzzle-board");

        puzzleBoard.classList.remove("preview-mode");
    }


    // 8. EXPORT FUNCTIONS
    

    return {
        render,
        togglePreview,
        hidePreview
    };

})();
