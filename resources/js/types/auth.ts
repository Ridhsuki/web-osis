export type User = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    avatar?: string;
};

export type Auth = {
    user: User;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
