"use client";

import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api/client";
import type { Bot } from "@/lib/api/types";
import { FormError, PageHeader, QueryState } from "@/components/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input, NativeSelect } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { BotNav } from "./bot-nav";

export function AppearancePage({ org, botId }: { org: string; botId: string }) {
  const bot = useQuery({
    queryKey: ["bot", org, botId],
    queryFn: async () => (await api<Bot>(`/organizations/${org}/bots/${botId}`)).data,
  });

  return (
    <>
      <PageHeader title="Appearance" description="Color, position and allowed domains for the widget (CHAT-2)." />
      <BotNav org={org} botId={botId} />
      <QueryState query={bot}>
        {(data) => <AppearanceForm org={org} botId={botId} bot={data} />}
      </QueryState>
    </>
  );
}

function AppearanceForm({ org, botId, bot }: { org: string; botId: string; bot: Bot }) {
  const [color, setColor] = useState(bot.settings.color);
  const [position, setPosition] = useState<"left" | "right">(bot.settings.position);
  const [domains, setDomains] = useState(bot.allowed_domains.join(", "));
  const [error, setError] = useState<string | null>(null);

  async function save() {
    setError(null);
    try {
      await api(`/organizations/${org}/bots/${botId}`, {
        method: "PATCH",
        body: {
          color,
          position,
          allowed_domains: domains.split(",").map((item) => item.trim()).filter(Boolean),
        },
      });
      toast.success("Appearance saved.");
    } catch (err) {
      setError(errorMessage(err));
    }
  }

  return (
    <Card>
      <CardContent className="grid gap-3 pt-6">
        <div className="space-y-2">
          <Label htmlFor="bot-color">Color</Label>
          <Input id="bot-color" value={color} onChange={(event) => setColor(event.target.value)} />
        </div>
        <div className="space-y-2">
          <Label htmlFor="bot-position">Position</Label>
          <NativeSelect id="bot-position" value={position} onChange={(event) => setPosition(event.target.value as "left" | "right")}>
            <option value="right">Right</option>
            <option value="left">Left</option>
          </NativeSelect>
        </div>
        <div className="space-y-2">
          <Label htmlFor="bot-domains">Allowed domains</Label>
          <Input id="bot-domains" value={domains} onChange={(event) => setDomains(event.target.value)} />
        </div>
        <FormError message={error} />
        <Button onClick={() => void save()}>Save</Button>
      </CardContent>
    </Card>
  );
}
