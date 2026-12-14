window.GameControls = (function () {

    // 1. CONNECT BUTTONS

    function bind(callbacks) {

        // New puzzle button.
        document.getElementById("new-game-btn")
            .addEventListener("click", callbacks.onNewGame);


        // Reset button.
        document.getElementById("reset-btn")
            .addEventListener("click", callbacks.onReset);


        // Hint button.
        document.getElementById("hint-btn")
            .addEventListener("click", callbacks.onHint);


        // Preview button.
        document.getElementById("preview-btn")
            .addEventListener("click", callbacks.onPreview);


        // Theme button.
        document.getElementById("theme-toggle")
            .addEventListener("click", callbacks.onThemeToggle);


        // Music button.
        document.getElementById("music-toggle")
            .addEventListener("click", callbacks.onMusicToggle);


        // Victory modal buttons.
        document.getElementById("play-again-btn")
            .addEventListener("click", callbacks.onNewGame);


        document.getElementById("close-win-btn")
            .addEventListener("click", callbacks.onCloseWin);


        // Connect keyboard controls.
        document.addEventListener("keydown", function (event) {

            const target = event.target;

            // Don't interfere with dropdowns or text inputs.
            if (
                target.tagName === "INPUT" ||
                target.tagName === "SELECT" ||
                target.tagName === "TEXTAREA"
            ) {
                return;
            }

            const arrowKeys = [
                "ArrowUp",
                "ArrowDown",
                "ArrowLeft",
                "ArrowRight"
            ];

            if (arrowKeys.includes(event.key)) {

                event.preventDefault();

                if (typeof callbacks.onArrowKey === "function") {

                    callbacks.onArrowKey(event.key);
                }
            }

        });

    }

    // 2. EXPORT FUNCTIONS

    return {
        bind
    };

})();
