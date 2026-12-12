// The shop and the admin dashboard are two "shells" of the same React app: each has its own stylesheets,
// written by the server into the page (spa.blade.php: <body data-shell="shop|admin">).
// Moving from one to the other inside the app would keep the wrong styles, so that move reloads the page.
export function wrongShell(name) {
  const shell = document.body.dataset.shell;
  return Boolean(shell) && shell !== name;
}
