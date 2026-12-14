export type PublicSearchDivisionItem = {
    id: number;
    name: string;
    url: string;
};

export type PublicSearchMemberItem = {
    id: number;
    name: string;
    gender_label: string;
    photo_url: string;
    url: string;
    search_text: string;
};

export type PublicSearchNewsItem = {
    id: number;
    title: string;
    slug: string;
    url: string;
    search_text: string;
};

export type PublicSearchIndex = {
    divisions: PublicSearchDivisionItem[];
    members: PublicSearchMemberItem[];
    news: PublicSearchNewsItem[];
};

export type PublicSearchResults = {
    divisions: PublicSearchDivisionItem[];
    members: PublicSearchMemberItem[];
    news: PublicSearchNewsItem[];
    totalMatched: number;
    displayedCount: number;
    hasResults: boolean;
};
