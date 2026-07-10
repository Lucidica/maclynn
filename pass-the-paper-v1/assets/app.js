function startCountdown(seconds, onEnd){
  const el = document.querySelector('[data-timer]');
  if(!el || !seconds) return;
  let left = Number(seconds);
  el.textContent = left;
  const id = setInterval(() => {
    left -= 1;
    el.textContent = Math.max(0, left);
    if(left <= 0){ clearInterval(id); onEnd && onEnd(); }
  }, 1000);
}

document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-play-form]');
  if(form){
    const seconds = Number(form.dataset.seconds || 15);
    const allowSkip = form.dataset.allowSkip === '1';
    startCountdown(seconds, () => {
      if(allowSkip){
        const skip = form.querySelector('input[name="skip"]');
        if(skip){ skip.value = '1'; form.submit(); }
      } else {
        const note = document.querySelector('[data-time-note]');
        if(note) note.textContent = 'Time is up — add a quick kind word to continue.';
      }
    });
  }
});
