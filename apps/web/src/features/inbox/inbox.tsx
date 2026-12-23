"use client";

import Link from "next/link";
import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api/client";
import type { Conversation } from "@/lib/api/types";
import { EmptyState, FormError, PageHeader, QueryState } from "@/components/states";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { NativeSelect, Textarea } from "@/components/ui/input";
import { formatDate } from "@/lib/utils";

export function InboxPage({ org }: { org: string }) {
  const [status, setStatus] = useState("");
  const query = useQuery({
    queryKey: ["conversations", org, status],
    queryFn: async () => (await api<Conversation[]>(`/organizations/${org}/conversations`, { query: { status } })).data,
    refetchInterval: 5000,
  });

  return (
    <>
      <PageHeader title="Inbox" description="Take over conversations, reply and resolve (HND-2)." />
      <div className="mb-4 max-w-xs">
        <NativeSelect aria-label="Filter by status" value={status} onChange={(event) => setStatus(event.target.value)}>
          <option value="">All statuses</option>
          <option value="open">Open</option>
          <option value="pending">Pending</option>
          <option value="resolved">Resolved</option>
        </NativeSelect>
      </div>
      <QueryState query={query} isEmpty={(items) => items.length === 0} empty={<EmptyState title="No conversations yet" />}>
        {(items) => (
          <ul className="divide-y divide-border rounded-xl border border-border bg-card">
            {items.map((conversation) => (
              <li key={conversation.id} className="flex items-center justify-between gap-3 p-4">
                <div>
                  <Link href={`/${org}/inbox/${conversation.id}`} className="font-medium hover:underline">
                    Visitor {conversation.visitor_id.slice(0, 8)}
                  </Link>
                  <p className="text-sm text-muted-foreground">{formatDate(conversation.last_message_at)}</p>
                </div>
                <Badge>{conversation.status}</Badge>
              </li>
            ))}
          </ul>
        )}
      </QueryState>
    </>
  );
}

export function ConversationPage({ org, conversationId }: { org: string; conversationId: string }) {
  const queryClient = useQueryClient();
  const [reply, setReply] = useState("");
  const [note, setNote] = useState("");
  const [error, setError] = useState<string | null>(null);
  const query = useQuery({
    queryKey: ["conversation", org, conversationId],
    queryFn: async () => (await api<Conversation>(`/organizations/${org}/conversations/${conversationId}`)).data,
    refetchInterval: 3000,
  });
  const refresh = () => queryClient.invalidateQueries({ queryKey: ["conversation", org, conversationId] });
  const send = useMutation({
    mutationFn: () => api(`/organizations/${org}/conversations/${conversationId}/reply`, { method: "POST", body: { content: reply } }),
    onSuccess: async () => {
      setReply("");
      await refresh();
    },
    onError: (err) => setError(errorMessage(err)),
  });

  const data = query.data;

  return (
    <>
      <PageHeader title="Conversation" description="Transcript, assignment and internal notes." />
      <FormError message={error} />
      {data ? (
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr]">
          <Card>
            <CardContent className="space-y-3 pt-6">
              {(data.messages ?? []).map((message) => (
                <div key={message.id} className="rounded-md border border-border p-3 text-sm">
                  <p className="mb-1 text-xs uppercase text-muted-foreground">{message.role}</p>
                  <p>{message.content}</p>
                </div>
              ))}
              <Textarea value={reply} onChange={(event) => setReply(event.target.value)} aria-label="Agent reply" />
              <Button onClick={() => send.mutate()} disabled={!reply.trim() || send.isPending}>
                Reply
              </Button>
            </CardContent>
          </Card>
          <div className="space-y-4">
            <Card>
              <CardContent className="space-y-2 pt-6">
                <p className="text-sm">Status: {data.status}</p>
                <div className="flex flex-wrap gap-2">
                  <Button size="sm" onClick={() => void api(`/organizations/${org}/conversations/${conversationId}`, { method: "PATCH", body: { takeover: true } }).then(() => refresh())}>
                    Take over
                  </Button>
                  <Button size="sm" variant="outline" onClick={() => void api(`/organizations/${org}/conversations/${conversationId}`, { method: "PATCH", body: { status: "resolved" } }).then(() => refresh())}>
                    Resolve
                  </Button>
                </div>
              </CardContent>
            </Card>
            <Card>
              <CardContent className="space-y-2 pt-6">
                <Textarea value={note} onChange={(event) => setNote(event.target.value)} aria-label="Internal note" />
                <Button
                  size="sm"
                  variant="outline"
                  onClick={() =>
                    void api(`/organizations/${org}/conversations/${conversationId}/notes`, { method: "POST", body: { body: note } })
                      .then(() => {
                        setNote("");
                        toast.success("Note added.");
                        return refresh();
                      })
                      .catch((err) => setError(errorMessage(err)))
                  }
                >
                  Add note
                </Button>
                {(data.notes ?? []).map((item) => (
                  <p key={item.id} className="text-sm text-muted-foreground">
                    {item.body}
                  </p>
                ))}
              </CardContent>
            </Card>
          </div>
        </div>
      ) : null}
    </>
  );
}
