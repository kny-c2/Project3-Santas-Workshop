window.Board = (function () {


    // 1. CREATE A SOLVED BOARD

    function createSolvedBoard(size) {

        const totalTiles = size * size;

        const board = [];

        for (let i = 1; i < totalTiles; i++) {

            board.push(i);
        }

        // The final position is always empty.
        board.push(0);

        return board;
    }


    // 2. FIND THE EMPTY SPACE

    function findEmptyTile(board) {

        return board.indexOf(0);
    }


    // 3. CHECK WHETHER A MOVE IS LEGAL

    function isValidMove(board, tileIndex, size) {

        const emptyIndex = findEmptyTile(board);

        // Make sure the selected position exists.
        if (
            tileIndex < 0 ||
            tileIndex >= board.length ||
            board[tileIndex] === 0
        ) {
            return false;
        }

        // Convert array positions into rows and columns.
        const tileRow = Math.floor(tileIndex / size);
        const tileColumn = tileIndex % size;

        const emptyRow = Math.floor(emptyIndex / size);
        const emptyColumn = emptyIndex % size;

        // Calculate the distance between the two positions.
        const rowDifference = Math.abs(tileRow - emptyRow);

        const columnDifference = Math.abs(tileColumn - emptyColumn);

        // Tiles can move only one space horizontally or vertically.
        return (
            rowDifference + columnDifference === 1
        );
    }

    // 4. MOVE A TILE

    function moveTile(board, tileIndex, size) {

        if (!isValidMove(board, tileIndex, size)) {

            return false;
        }

        const emptyIndex = findEmptyTile(board);

        // Exchange the selected tile and the empty space.
        [
            board[tileIndex],
            board[emptyIndex]
        ] = [
                board[emptyIndex],
                board[tileIndex]
            ];

        return true;
    }


    // 5. FIND ALL MOVABLE TILES

    function getMovableTiles(board, size) {

        const emptyIndex = findEmptyTile(board);

        const emptyRow = Math.floor(emptyIndex / size);

        const emptyColumn = emptyIndex % size;

        const movableTiles = [];

        // Check the four possible directions.
        const directions = [
            [-1, 0], // Up
            [1, 0],  // Down
            [0, -1], // Left
            [0, 1]   // Right
        ];

        directions.forEach(function (direction) {

            const newRow = emptyRow + direction[0];

            const newColumn = emptyColumn + direction[1];

            // Make sure the position stays inside the board.
            if (
                newRow >= 0 &&
                newRow < size &&
                newColumn >= 0 &&
                newColumn < size
            ) {

                const index = newRow * size + newColumn;

                movableTiles.push(index);
            }

        });

        return movableTiles;
    }


    // 6. SHUFFLE THE BOARD

    function shuffleBoard(size, shuffleMoves = 1000) {

        // Always start from a solved board.
        const board = createSolvedBoard(size);

        let previousEmptyIndex = -1;

        for (let i = 0; i < shuffleMoves; i++) {

            const movableTiles = getMovableTiles(board, size);

            const emptyIndex = findEmptyTile(board);

            // Avoid immediately undoing the previous move.
            const possibleMoves = movableTiles.filter(function (index) {

                return index !== previousEmptyIndex;

            });

            const choices = possibleMoves.length > 0
                ? possibleMoves
                : movableTiles;

            const randomIndex = Math.floor(
                Math.random() * choices.length
            );

            const selectedTile = choices[randomIndex];

            // Remember the empty position before moving.
            previousEmptyIndex = emptyIndex;

            moveTile(board, selectedTile, size);
        }

        return board;
    }


    // 7. CHECK IF THE PUZZLE IS SOLVED

    function isSolved(board, size) {

        const solvedBoard = createSolvedBoard(size);

        return board.every(function (tile, index) {

            return tile === solvedBoard[index];

        });
    }


    // 8. EXPORT FUNCTIONS

    return {
        createSolvedBoard,
        findEmptyTile,
        isValidMove,
        moveTile,
        getMovableTiles,
        shuffleBoard,
        isSolved
    };

})();
