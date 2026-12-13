// PSAJ-JAM: baca waktu lokal laptop/perangkat, bukan timezone server.
const clock = document.querySelector('#local-clock');
const date = document.querySelector('#local-date');
const hourHand = document.querySelector('#clock-hour-hand');
const minuteHand = document.querySelector('#clock-minute-hand');
const secondHand = document.querySelector('#clock-second-hand');

if (clock && date) {
    const timeFormatter = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    });
    const dateFormatter = new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const updateClock = () => {
        const now = new Date();
        const hours = now.getHours() % 12;
        const minutes = now.getMinutes();
        const seconds = now.getSeconds();

        clock.textContent = timeFormatter.format(now);
        date.textContent = dateFormatter.format(now);
        clock.dateTime = now.toISOString();
        date.dateTime = now.toISOString();

        if (hourHand && minuteHand && secondHand) {
            hourHand.style.transform = `rotate(${(hours * 30) + (minutes * 0.5)}deg)`;
            minuteHand.style.transform = `rotate(${(minutes * 6) + (seconds * 0.1)}deg)`;
            secondHand.style.transform = `rotate(${seconds * 6}deg)`;
        }
    };

    updateClock();
    window.setInterval(updateClock, 1000);
}
