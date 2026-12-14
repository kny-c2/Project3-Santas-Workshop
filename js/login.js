// login.js: the login page. Uses login() and register() from api.js.
// The checks here are for convenience (instant feedback). The PHP files check
// everything again, because anything in the browser can be bypassed.

const form = document.getElementById('login-form');
const usernameBox = document.getElementById('username');
const passwordBox = document.getElementById('password');
const displayNameBox = document.getElementById('display-name');

// Quick checks before bothering the server. Returns an error message, or '' if it looks fine.
function checkInputs() {
  const username = usernameBox.value.trim();
  if (!/^[A-Za-z0-9_]{3,30}$/.test(username)) {
    usernameBox.focus();
    return 'Username must be 3-30 letters, numbers, or _';
  }
  if (passwordBox.value.length < 8) {
    passwordBox.focus();
    return 'Password must be at least 8 characters';
  }
  return '';
}

// After logging in or signing up, go to the game
function handleResult(result) {
  if (result.ok) {
    showStatus('Welcome, ' + result.user.display_name + '! Loading the workshop...', 'success');
    location.href = 'index.html';
  } else {
    showStatus(result.error, 'error');           // the server's message, e.g. "Wrong username or password"
  }
}

// "Log in" button (submitting the form)
form.addEventListener('submit', async function (event) {
  event.preventDefault();                        // built in: stop the browser from reloading the page
  const problem = checkInputs();
  if (problem) {
    showStatus(problem, 'error');
    return;
  }
  showStatus('Logging in...');
  handleResult(await login(usernameBox.value.trim(), passwordBox.value));
});

// "Create account" button
document.getElementById('register-button').addEventListener('click', async function () {
  const problem = checkInputs();
  if (problem) {
    showStatus(problem, 'error');
    return;
  }
  showStatus('Creating your account...');
  handleResult(await register(usernameBox.value.trim(), passwordBox.value, displayNameBox.value.trim()));
});

// Already logged in? Skip straight to the game.
getMe().then(function (me) {
  if (me.ok) {
    location.href = 'index.html';
  }
});
