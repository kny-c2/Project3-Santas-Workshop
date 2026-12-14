
window.GameTimer = (function () {

    // Stores the number of elapsed seconds.
    let elapsedSeconds = 0;

    // Stores the interval used by the timer.
    let timerInterval = null;


    // Converts seconds into MM:SS format.
    function formatTime(seconds) {

        const minutes = Math.floor(seconds / 60);

        const remainingSeconds = seconds % 60;

        // Add a zero in front of single-digit numbers.
        const formattedMinutes = String(minutes).padStart(2, "0");

        const formattedSeconds = String(remainingSeconds).padStart(2, "0");

        return `${formattedMinutes}:${formattedSeconds}`;
    }


    // Starts the timer.
    function start(onTick) {

        // Prevent multiple timers from running.
        if (timerInterval !== null) {
            return;
        }

        timerInterval = setInterval(function () {

            elapsedSeconds++;

            // Update the page if a callback was provided.
            if (typeof onTick === "function") {
                onTick(elapsedSeconds, formatTime(elapsedSeconds));
            }

        }, 1000);
    }


    // Stops the timer.
    function stop() {

        if (timerInterval !== null) {

            clearInterval(timerInterval);

            timerInterval = null;
        }
    }


    // Resets the timer back to zero.
    function reset() {

        stop();

        elapsedSeconds = 0;
    }


    // Returns the current elapsed time.
    function getSeconds() {

        return elapsedSeconds;
    }


    // Returns the formatted time.
    function getFormattedTime() {

        return formatTime(elapsedSeconds);
    }


    // Make these functions available to other JS files.
    return {
        start,
        stop,
        reset,
        getSeconds,
        getFormattedTime
    };

})();
