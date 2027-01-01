/** Saves a file that came from the API. */
export function downloadBlob(blob, filename) {
  const url = URL.createObjectURL(blob);
  Object.assign(document.createElement('a'), { href: url, download: filename }).click();
  // Later, because some browsers start reading the file after the click.
  setTimeout(() => URL.revokeObjectURL(url), 10000);
}
