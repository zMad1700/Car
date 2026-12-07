export const QUICK_TIME_SLOTS = [
    { time: '07:00', label: '7:00 AM' },
    { time: '08:00', label: '8:00 AM' },
    { time: '09:00', label: '9:00 AM' },
    { time: '10:00', label: '10:00 AM' },
    { time: '12:00', label: '12:00 PM' },
    { time: '14:00', label: '2:00 PM' },
    { time: '16:00', label: '4:00 PM' },
    { time: '17:00', label: '5:00 PM' },
    { time: '19:00', label: '7:00 PM' },
    { time: '21:00', label: '9:00 PM' },
];

export function toDateKey(date) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function toLocalDateTimeInput(date) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${toDateKey(date)}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function getSlotBlockedEndMs(slot) {
    if (slot?.blocked_until) {
        return new Date(slot.blocked_until).getTime();
    }
    const end = new Date(slot.return_date);
    end.setDate(end.getDate() + 1);
    end.setHours(23, 59, 59, 999);
    return end.getTime();
}

export function getQuickSlotsForDate(dateKey, reservedSlots = [], minTimestampMs = null) {
    if (!dateKey) return [];
    const nowThreshold = Date.now() - 5 * 60 * 1000;
    const minCutoff = minTimestampMs ? Math.max(nowThreshold, minTimestampMs) : nowThreshold;

    return QUICK_TIME_SLOTS.map((qt) => {
        const pointMs = new Date(`${dateKey}T${qt.time}:00`).getTime();
        const isPast = pointMs <= minCutoff;
        const isBooked = reservedSlots.some((slot) => {
            const sStart = new Date(slot.pickup_date).getTime();
            const sEnd = getSlotBlockedEndMs(slot);
            return pointMs >= sStart && pointMs <= sEnd;
        });

        return {
            ...qt,
            isPast,
            isBooked,
            disabled: isPast || isBooked,
        };
    });
}

export function getDayAvailabilityStatus(dateKey, reservedSlots = [], minTimestampMs = null) {
    const dayStart = new Date(`${dateKey}T00:00:00`).getTime();
    const dayEnd = new Date(`${dateKey}T23:59:59`).getTime();

    let coveredMs = 0;
    let hasAnyOverlap = false;

    for (const slot of reservedSlots) {
        const sStart = new Date(slot.pickup_date).getTime();
        const sEnd = getSlotBlockedEndMs(slot);
        if (sStart <= dayEnd && sEnd >= dayStart) {
            hasAnyOverlap = true;
            const overlapStart = Math.max(dayStart, sStart);
            const overlapEnd = Math.min(dayEnd, sEnd);
            if (overlapEnd > overlapStart) {
                coveredMs += overlapEnd - overlapStart;
            }
        }
    }

    if (coveredMs >= 22 * 60 * 60 * 1000) return 'booked';

    const slots = getQuickSlotsForDate(dateKey, reservedSlots, minTimestampMs);
    const hasOpenSlot = slots.some((s) => !s.disabled);

    if (!hasOpenSlot) {
        return slots.some((s) => s.isBooked) ? 'booked' : 'closed';
    }

    if (hasAnyOverlap || slots.some((s) => s.isPast)) {
        return 'partial';
    }

    return 'available';
}

export function findScheduleConflict(pickupDateStr, returnDateStr, reservedSlots = []) {
    if (!pickupDateStr || !returnDateStr || !reservedSlots.length) return null;
    const startMs = new Date(pickupDateStr).getTime();
    const endDate = new Date(returnDateStr);
    const rawEndMs = endDate.getTime();
    if (Number.isNaN(startMs) || Number.isNaN(rawEndMs) || rawEndMs <= startMs) return null;

    const bufferedReturn = new Date(endDate);
    bufferedReturn.setDate(bufferedReturn.getDate() + 1);
    bufferedReturn.setHours(23, 59, 59, 999);
    const newBlockedUntilMs = bufferedReturn.getTime();

    const startDay = new Date(startMs);
    startDay.setDate(startDay.getDate() - 1);
    startDay.setHours(0, 0, 0, 0);

    return reservedSlots.find((slot) => {
        const slotStart = new Date(slot.pickup_date).getTime();
        const slotBlockedEnd = getSlotBlockedEndMs(slot);
        return slotStart <= newBlockedUntilMs && slotBlockedEnd >= startMs;
    }) || null;
}

export function formatScheduleDateTime(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}
