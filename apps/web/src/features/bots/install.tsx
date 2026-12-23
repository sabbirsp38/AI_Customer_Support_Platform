"use client";

import { useQuery } from "@tanstack/react-query";
import { api } from "@/lib/api/client";
import type { Bot } from "@/lib/api/types";
import { PageHeader } from "@/components/states";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { BotNav } from "./bot-nav";

export function InstallPage({ org, botId }: { org: string; botId: string }) {
  const bot = useQuery({
    queryKey: ["bot", org, botId],
    queryFn: async () => (await api<Bot>(`/organizations/${org}/bots/${botId}`)).data,
  });
  const origin = typeof window !== "undefined" ? window.location.origin : "http://localhost:3000";
  const snippet = bot.data
    ? `<script src="${origin}/widget.js" data-bot="${bot.data.public_key}" async></script>`
    : "";

  return (
    <>
      <PageHeader title="Install" description="Paste this snippet on an allowed domain (CHAT-2)." />
      <BotNav org={org} botId={botId} />
      <Card>
        <CardHeader>
          <CardTitle>Embed snippet</CardTitle>
          <CardDescription>The widget renders in an isolated iframe and discloses that visitors are chatting with AI.</CardDescription>
        </CardHeader>
        <CardContent>
          <pre className="overflow-x-auto rounded-md bg-muted p-4 text-sm">{snippet}</pre>
        </CardContent>
      </Card>
    </>
  );
}
