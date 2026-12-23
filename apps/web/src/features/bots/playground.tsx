"use client";

import { useState } from "react";
import { useMutation } from "@tanstack/react-query";
import { api, errorMessage } from "@/lib/api/client";
import type { PlaygroundResult } from "@/lib/api/types";
import { FormError, PageHeader } from "@/components/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Textarea } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { BotNav } from "./bot-nav";

export function PlaygroundPage({ org, botId }: { org: string; botId: string }) {
  const [question, setQuestion] = useState("How long does shipping take?");
  const [error, setError] = useState<string | null>(null);
  const mutation = useMutation({
    mutationFn: async () =>
      (await api<PlaygroundResult>(`/organizations/${org}/bots/${botId}/playground`, { method: "POST", body: { question } })).data,
    onError: (err) => setError(errorMessage(err)),
  });

  return (
    <>
      <PageHeader title="Playground" description="Test retrieval and answers with sources and scores (BOT-1)." />
      <BotNav org={org} botId={botId} />
      <Card>
        <CardHeader>
          <CardTitle>Ask a question</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3">
          <Label htmlFor="playground-question">Question</Label>
          <Textarea id="playground-question" value={question} onChange={(event) => setQuestion(event.target.value)} />
          <Button onClick={() => mutation.mutate()} disabled={mutation.isPending || !question.trim()}>
            {mutation.isPending ? "Thinking…" : "Ask"}
          </Button>
          <FormError message={error} />
        </CardContent>
      </Card>
      {mutation.data ? (
        <div className="mt-6 grid gap-4 lg:grid-cols-2">
          <Card>
            <CardHeader>
              <CardTitle>Answer</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
              <p>{mutation.data.answer}</p>
              <p>Confidence: {mutation.data.confidence.toFixed(2)}</p>
              <p>Latency: {mutation.data.latency_ms} ms</p>
              <p>Escalate: {mutation.data.escalate ? "yes" : "no"}</p>
            </CardContent>
          </Card>
          <Card>
            <CardHeader>
              <CardTitle>Sources</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
              {mutation.data.sources.map((source) => (
                <div key={source.id} className="rounded-md border border-border p-3">
                  <p className="font-medium">Score {source.score.toFixed(3)}</p>
                  <p className="text-muted-foreground">{source.content}</p>
                </div>
              ))}
            </CardContent>
          </Card>
        </div>
      ) : null}
    </>
  );
}
