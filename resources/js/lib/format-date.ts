const indonesianDateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

/**
 * Format a normalized YYYY-MM-DD publication date into Indonesian using UTC
 * so local client timezones never shift the calendar day.
 */
export function formatIndonesianDate(
    dateString: string | null | undefined,
): string {
    if (!dateString) {
        return '-';
    }

    const trimmed = dateString.trim();
    const dateOnlyMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(trimmed);
    const parsedDate = dateOnlyMatch
        ? new Date(
              Date.UTC(
                  Number(dateOnlyMatch[1]),
                  Number(dateOnlyMatch[2]) - 1,
                  Number(dateOnlyMatch[3]),
              ),
          )
        : new Date(trimmed);

    if (Number.isNaN(parsedDate.getTime())) {
        return dateString;
    }

    return indonesianDateFormatter.format(parsedDate);
}
