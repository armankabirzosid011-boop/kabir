import { get, post } from "../lib/apiClient";

export interface ChatConversation {
  id: number;
  patient_id: number;
  subject: string | null;
  status: string;
  assigned_staff_id: number | null;
  last_message_at: string | null;
  patient_name?: string;
}

export interface ChatMessageRecord {
  id: number;
  conversation_id: number;
  sender_type: "patient" | "staff";
  sender_user_id: number | null;
  sender_patient_id: number | null;
  staff_name: string | null;
  patient_name: string | null;
  message_body: string;
  status: string;
  created_at: string;
}

export const chatService = {
  listConversations(patientId?: number) {
    return get<{ items: ChatConversation[] }>("/chat/conversations-list.php", {
      patient_id: patientId,
      limit: 50,
    });
  },
  createConversation(patientId?: number, assignedStaffId?: number) {
    return post<{ id: number; duplicate_reused?: boolean }>("/chat/conversation-create.php", {
      patient_id: patientId,
      assigned_staff_id: assignedStaffId,
    });
  },
  listMessages(conversationId: number, afterId = 0) {
    return get<{ items: ChatMessageRecord[] }>("/chat/messages-list.php", {
      conversation_id: conversationId,
      after_id: afterId,
      limit: 100,
    });
  },
  sendMessage(conversationId: number, body: string, clientKey: string) {
    return post<ChatMessageRecord>("/chat/message-send.php", {
      conversation_id: conversationId,
      message_body: body,
      client_key: clientKey,
    });
  },
  markRead(conversationId: number) {
    return post<{ conversation_id: number; last_read_message_id: number }>("/chat/mark-read.php", {
      conversation_id: conversationId,
    });
  },
  unreadCount() {
    return get<{ count: number }>("/chat/unread-count.php");
  },
};
