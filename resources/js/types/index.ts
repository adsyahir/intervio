export * from './auth';
export * from './navigation';
export * from './ui';

export type Room = {
    id: number;
    user_id: number;
    title: string;
    slug: string;
    status: 'waiting' | 'active' | 'ended';
    scheduled_at: string | null;
    started_at: string | null;
    ended_at: string | null;
    created_at: string;
    updated_at: string;
    participants?: RoomParticipant[];
    messages?: Message[];
};

export type RoomParticipant = {
    id: number;
    room_id: number;
    name: string;
    joined_at: string | null;
    left_at: string | null;
    created_at: string;
    updated_at: string;
};

export type Message = {
    id: number;
    room_id: number;
    sender_name: string;
    sender_role: 'interviewer' | 'candidate';
    body: string;
    created_at: string;
    updated_at: string;
};
