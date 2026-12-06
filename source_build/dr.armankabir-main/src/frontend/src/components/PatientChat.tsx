import { Button } from "@/components/ui/button";
import { ScrollArea } from "@/components/ui/scroll-area";
import { format } from "date-fns";
import { CheckCheck, MessageCircle, Send, X } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { toast } from "sonner";
import { chatService, type ChatConversation, type ChatMessageRecord } from "../services/chat";

interface PatientChatProps {
  patientId: number;
  currentRole: string;
  currentUserName: string;
  patientName?: string;
  floating?: boolean;
  onClose?: () => void;
}

export default function PatientChat({
  patientId,
  currentRole,
  currentUserName,
  floating = false,
  onClose,
}: PatientChatProps) {
  const [conversation, setConversation] = useState<ChatConversation | null>(null);
  const [messages, setMessages] = useState<ChatMessageRecord[]>([]);
  const [text, setText] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(false);
  const [sending, setSending] = useState(false);
  const bottomRef = useRef<HTMLDivElement>(null);
  const conversationRef = useRef<number | null>(null);
  const latestMessageIdRef = useRef(0);

  const loadConversation = async () => {
    setLoading(true);
    setError(false);
    try {
      const result = await chatService.listConversations(
        currentRole === "patient" ? undefined : patientId,
      );
      let active = (result.items ?? []).find((item) => item.status === "open") ?? null;
      if (!active) {
        const created = await chatService.createConversation(
          currentRole === "patient" ? undefined : patientId,
        );
        active = {
          id: created.id,
          patient_id: patientId,
          subject: "Patient conversation",
          status: "open",
          assigned_staff_id: null,
          last_message_at: null,
        };
      }
      conversationRef.current = active.id;
      setConversation(active);
      const messageResult = await chatService.listMessages(active.id);
      setMessages(messageResult.items ?? []);
      latestMessageIdRef.current =
        (messageResult.items ?? []).reduce((latest, message) =>
          Math.max(latest, message.id), 0);
      await chatService.markRead(active.id);
    } catch {
      setError(true);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    void loadConversation();
  }, [patientId, currentRole]);

  useEffect(() => {
    if (!conversationRef.current) return;
    const conversationId = conversationRef.current;
    const poll = window.setInterval(async () => {
      try {
        const afterId = latestMessageIdRef.current;
        const result = await chatService.listMessages(conversationId, afterId);
        if ((result.items ?? []).length > 0) {
          setMessages((current) => {
            const existing = new Set(current.map((message) => message.id));
            return [...current, ...(result.items ?? []).filter((message) => !existing.has(message.id))];
          });
          latestMessageIdRef.current = (result.items ?? []).reduce(
            (latest, message) => Math.max(latest, message.id),
            latestMessageIdRef.current,
          );
          await chatService.markRead(conversationId);
        }
      } catch {
        // Polling failures are retried by the next interval.
      }
    }, 5000);
    return () => window.clearInterval(poll);
  }, [conversation?.id]);

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: "smooth" });
  }, [messages]);

  const sendMessage = async () => {
    const body = text.trim();
    if (!body || !conversation || sending) return;
    setSending(true);
    const clientKey =
      typeof crypto !== "undefined" && "randomUUID" in crypto
        ? crypto.randomUUID()
        : `${Date.now()}_${Math.random().toString(36).slice(2)}`;
    try {
      const sent = await chatService.sendMessage(conversation.id, body, clientKey);
      setMessages((current) =>
        current.some((message) => message.id === sent.id)
          ? current
          : [...current, sent],
      );
      latestMessageIdRef.current = Math.max(latestMessageIdRef.current, sent.id);
      setText("");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to send message");
    } finally {
      setSending(false);
    }
  };

  const inner = (
    <div className="flex h-full flex-col">
      <div className="flex items-center justify-between rounded-t-xl border-b bg-teal-600 px-4 py-3">
        <div className="flex items-center gap-2">
          <MessageCircle className="h-4 w-4 text-white" />
          <span className="text-sm font-semibold text-white">Patient Chat</span>
        </div>
        {onClose && (
          <button type="button" onClick={onClose} className="text-white/80 hover:text-white" aria-label="Close chat">
            <X className="h-4 w-4" />
          </button>
        )}
      </div>

      {loading ? (
        <div className="flex-1 py-10 text-center text-sm text-muted-foreground">Loading conversation...</div>
      ) : error ? (
        <div className="flex-1 py-10 text-center">
          <p className="text-sm text-destructive">Unable to load chat.</p>
          <Button size="sm" variant="outline" className="mt-3" onClick={() => void loadConversation()}>Retry</Button>
        </div>
      ) : (
        <ScrollArea className="flex-1 px-4 py-3">
          {messages.length === 0 ? (
            <div className="py-8 text-center text-muted-foreground" data-ocid="patient_chat.empty_state">
              <MessageCircle className="mx-auto mb-2 h-8 w-8" />
              <p className="text-sm">No messages yet</p>
              <p className="mt-1 text-xs">Start a conversation</p>
            </div>
          ) : (
            <div className="space-y-3">
              {messages.map((message) => {
                const isOwn =
                  (currentRole === "patient" && message.sender_type === "patient") ||
                  (currentRole !== "patient" && message.sender_type === "staff");
                const name = message.sender_type === "patient"
                  ? message.patient_name
                  : message.staff_name;
                return (
                  <div key={message.id} className={`flex flex-col ${isOwn ? "items-end" : "items-start"}`} data-ocid="patient_chat.row">
                    <div className={`max-w-[75%] rounded-2xl px-3 py-2 ${isOwn ? "rounded-br-sm bg-teal-600 text-white" : "rounded-bl-sm bg-muted text-foreground"}`}>
                      {!isOwn && name && <p className="mb-0.5 text-[10px] font-semibold opacity-70">{name}</p>}
                      <p className="text-sm leading-relaxed">{message.message_body}</p>
                      <p className={`mt-0.5 text-[10px] ${isOwn ? "text-teal-100" : "text-muted-foreground"}`}>
                        {format(new Date(message.created_at), "h:mm a")} · {message.status === "sent" ? "Stored" : message.status}
                      </p>
                    </div>
                    {isOwn && <CheckCheck className="mt-0.5 h-3 w-3 text-teal-500" />}
                  </div>
                );
              })}
              <div ref={bottomRef} />
            </div>
          )}
        </ScrollArea>
      )}

      <div className="flex gap-2 border-t px-3 py-3">
        <input
          className="flex-1 rounded-full border border-input bg-background px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300"
          placeholder="Type a message..."
          value={text}
          onChange={(event) => setText(event.target.value)}
          onKeyDown={(event) => {
            if (event.key === "Enter" && !event.shiftKey) void sendMessage();
          }}
          disabled={loading || error || !conversation}
          data-ocid="patient_chat.input"
        />
        <Button
          size="sm"
          onClick={() => void sendMessage()}
          disabled={!text.trim() || sending || loading || error || !conversation}
          className="h-9 w-9 rounded-full bg-teal-600 p-0 text-white hover:bg-teal-700"
          data-ocid="patient_chat.submit_button"
        >
          <Send className="h-3.5 w-3.5" />
        </Button>
      </div>
    </div>
  );

  if (floating) {
    return <div className="fixed bottom-6 right-6 z-50 flex h-[420px] w-80 flex-col overflow-hidden rounded-xl border border-border bg-card shadow-2xl" data-ocid="patient_chat.modal">{inner}</div>;
  }
  return <div className="flex min-h-[380px] flex-col overflow-hidden rounded-xl border border-border bg-card shadow-sm" data-ocid="patient_chat.panel">{inner}</div>;
}
