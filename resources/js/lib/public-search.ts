import type { PublicSearchIndex, PublicSearchResults } from '@/types/search';

export const PUBLIC_SEARCH_LIMITS = {
    divisions: 3,
    members: 4,
    news: 3,
} as const;

export const EMPTY_PUBLIC_SEARCH_INDEX: PublicSearchIndex = {
    divisions: [],
    members: [],
    news: [],
};

/**
 * Filter the shared public search index locally using trimmed case-insensitive
 * matching and apply prototype per-group display limits after matching.
 */
export function filterPublicSearchIndex(
    index: PublicSearchIndex | null | undefined,
    query: string,
): PublicSearchResults {
    const normalizedQuery = query.trim().toLowerCase();

    if (normalizedQuery === '') {
        return {
            divisions: [],
            members: [],
            news: [],
            totalMatched: 0,
            displayedCount: 0,
            hasResults: false,
        };
    }

    const source = index ?? EMPTY_PUBLIC_SEARCH_INDEX;

    const matchedDivisions = (source.divisions ?? []).filter((division) =>
        division.name.toLowerCase().includes(normalizedQuery),
    );

    const matchedMembers = (source.members ?? []).filter(
        (member) =>
            member.name.toLowerCase().includes(normalizedQuery) ||
            member.gender_label.toLowerCase().includes(normalizedQuery),
    );

    const matchedNews = (source.news ?? []).filter((article) =>
        article.title.toLowerCase().includes(normalizedQuery),
    );

    const divisions = matchedDivisions.slice(0, PUBLIC_SEARCH_LIMITS.divisions);
    const members = matchedMembers.slice(0, PUBLIC_SEARCH_LIMITS.members);
    const news = matchedNews.slice(0, PUBLIC_SEARCH_LIMITS.news);

    const totalMatched =
        matchedDivisions.length + matchedMembers.length + matchedNews.length;
    const displayedCount = divisions.length + members.length + news.length;

    return {
        divisions,
        members,
        news,
        totalMatched,
        displayedCount,
        hasResults: displayedCount > 0,
    };
}

/**
 * Build a concise Indonesian screen-reader announcement describing total
 * matching results and any applied per-group truncation.
 */
export function formatSearchAnnouncement(
    query: string,
    results: PublicSearchResults,
): string {
    const trimmed = query.trim();

    if (trimmed === '') {
        return '';
    }

    if (results.totalMatched === 0) {
        return `Tidak ditemukan hasil untuk "${trimmed}".`;
    }

    if (results.totalMatched > results.displayedCount) {
        return `Ditemukan ${results.totalMatched} hasil pencarian, menampilkan ${results.displayedCount} hasil teratas.`;
    }

    return `Ditemukan ${results.displayedCount} hasil pencarian.`;
}
