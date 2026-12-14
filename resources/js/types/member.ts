/**
 * Public member payload shared by the Divisi page, the Anggota directory, the
 * member card, and the member detail modal.
 */
export type PublicMember = {
    id: number;
    division_id: number;
    name: string;
    gender: 'male' | 'female';
    gender_label: string;
    photo_url: string;
    vision_mission: string;
    division_name: string;
    registered_at_label: string | null;
};
