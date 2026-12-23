"use client";

import { FormEvent, useEffect, useMemo, useState } from "react";
import { useParams, useSearchParams } from "next/navigation";

type ChatMessage = { id: string; role: string; content: string };

export default function EmbedPage() {
  const params = useParams<{ publicKey: string }>();
  const search = useSearchParams();
  const publicKey = params.publicKey;
  const parentOrigin = search.get("parent") ?? "";
  const [token, setToken] = useState<string | null>(null);
  const [conversationId, setConversationId] = useState<string | null>(null);
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [draft, setDraft] = useState("");
  const [config, setConfig] = useState<{ welcome_message: string; color: string; disclosure: string; name: string } | null>(null);
  const [busy, setBusy] = useState(false);

  const headers = useMemo(
    () => ({
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-Parent-Origin": parentOrigin,
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    }),
    [parentOrigin, token],
  );

  useEffect(() => {
    void fetch(`/widget/v1/bots/${publicKey}`, { credentials: "omit", headers: { Accept: "application/json", "X-Parent-Origin": parentOrigin } })
      .then((response) => response.json())
      .then((payload) => setConfig(payload.data));
  }, [publicKey, parentOrigin]);

  useEffect(() => {
    void fetch("/widget/v1/conversations", {
      method: "POST",
      credentials: "omit",
      headers: { Accept: "application/json", "Content-Type": "application/json", "X-Parent-Origin": parentOrigin },
      body: JSON.stringify({ public_key: publicKey, parent_origin: parentOrigin }),
    })
      .then((response) => response.json())
      .then((payload) => {
        setToken(payload.data.token);
        setConversationId(payload.data.conversation_id);
      });
  }, [publicKey, parentOrigin]);

  useEffect(() => {
    if (!conversationId || !token) return;
    const timer = window.setInterval(() => {
      void fetch(`/widget/v1/conversations/${conversationId}`, { credentials: "omit", headers })
        .then((response) => response.json())
        .then((payload) => {
          const next = (payload.data?.messages ?? []) as ChatMessage[];
          setMessages((current) => {
            const ids = new Set(current.map((item) => item.id));
            return [...current, ...next.filter((item) => !ids.has(item.id))];
          });
        });
    }, 2500);
    return () => window.clearInterval(timer);
  }, [conversationId, token, headers]);

  async function send(event: FormEvent) {
    event.preventDefault();
    if (!draft.trim() || !conversationId || !token) return;
    setBusy(true);
    const content = draft.trim();
    setDraft("");
    const clientMessageId = crypto.randomUUID();
    const response = await fetch(`/widget/v1/conversations/${conversationId}/messages`, {
      method: "POST",
      credentials: "omit",
      headers,
      body: JSON.stringify({ content, client_message_id: clientMessageId }),
    });
    if (response.headers.get("content-type")?.includes("text/event-stream") && response.body) {
      const reader = response.body.getReader();
      const decoder = new TextDecoder();
      let buffer = "";
      let ai = "";
      while (true) {
        const { done, value } = await reader.read();
        if (done) break;
        buffer += decoder.decode(value, { stream: true });
        const parts = buffer.split("\n\n");
        buffer = parts.pop() ?? "";
        for (const part of parts) {
          const eventName = part.split("\n").find((line) => line.startsWith("event:"))?.slice(6).trim();
          const dataLine = part.split("\n").find((line) => line.startsWith("data:"))?.slice(5).trim();
          if (!dataLine) continue;
          const payload = JSON.parse(dataLine) as ChatMessage & { delta?: string };
          if (eventName === "visitor") setMessages((current) => [...current.filter((item) => item.id !== payload.id), payload]);
          if (eventName === "token") {
            ai += payload.delta ?? "";
            setMessages((current) => {
              const without = current.filter((item) => item.id !== "streaming");
              return [...without, { id: "streaming", role: "ai", content: ai }];
            });
          }
          if (eventName === "done") {
            setMessages((current) => [...current.filter((item) => item.id !== "streaming" && item.id !== payload.id), payload]);
          }
        }
      }
    }
    setBusy(false);
  }

  return (
    <div className="flex h-screen flex-col bg-white text-slate-900">
      <header className="px-4 py-3 text-white" style={{ background: config?.color ?? "#2563eb" }}>
        <p className="font-semibold">{config?.name ?? "Support"}</p>
        <p className="text-xs opacity-90">{config?.disclosure ?? "You are chatting with an AI assistant."}</p>
      </header>
      <div className="flex-1 space-y-2 overflow-y-auto p-4">
        {messages.map((message) => (
          <div key={message.id} className={`max-w-[85%] rounded-lg px-3 py-2 text-sm ${message.role === "visitor" ? "ml-auto bg-slate-900 text-white" : "bg-slate-100"}`}>
            {message.content}
          </div>
        ))}
      </div>
      <form onSubmit={(event) => void send(event)} className="flex gap-2 border-t p-3">
        <input
          aria-label="Message"
          className="flex-1 rounded-md border px-3 py-2 text-sm"
          value={draft}
          onChange={(event) => setDraft(event.target.value)}
        />
        <button type="submit" disabled={busy} className="rounded-md bg-slate-900 px-3 py-2 text-sm text-white">
          Send
        </button>
        <button
          type="button"
          className="rounded-md border px-3 py-2 text-sm"
          onClick={() =>
            conversationId &&
            token &&
            void fetch(`/widget/v1/conversations/${conversationId}/handoff`, {
              method: "POST",
              headers,
              body: JSON.stringify({ reason: "visitor_request" }),
            })
          }
        >
          Human
        </button>
      </form>
    </div>
  );
}
