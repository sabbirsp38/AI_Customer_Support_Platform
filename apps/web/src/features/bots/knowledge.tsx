"use client";

import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api/client";
import type { Bot, KnowledgeSource } from "@/lib/api/types";
import { EmptyState, FormError, PageHeader, QueryState } from "@/components/states";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, Textarea } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { BotNav } from "./bot-nav";

export function KnowledgePage({ org, botId }: { org: string; botId: string }) {
  const queryClient = useQueryClient();
  const [error, setError] = useState<string | null>(null);
  const [question, setQuestion] = useState("");
  const [answer, setAnswer] = useState("");
  const [url, setUrl] = useState("");
  const bot = useQuery({
    queryKey: ["bot", org, botId],
    queryFn: async () => (await api<Bot>(`/organizations/${org}/bots/${botId}`)).data,
  });
  const sources = useQuery({
    queryKey: ["sources", org, botId],
    queryFn: async () => (await api<KnowledgeSource[]>(`/organizations/${org}/bots/${botId}/sources`)).data,
    refetchInterval: 4000,
  });

  const refresh = () => queryClient.invalidateQueries({ queryKey: ["sources", org, botId] });

  const faq = useMutation({
    mutationFn: () =>
      api(`/organizations/${org}/bots/${botId}/sources`, {
        method: "POST",
        body: { type: "faq", name: question, question, answer },
      }),
    onSuccess: async () => {
      toast.success("FAQ queued.");
      setQuestion("");
      setAnswer("");
      await refresh();
    },
    onError: (err) => setError(errorMessage(err)),
  });

  const crawl = useMutation({
    mutationFn: (type: "url" | "sitemap") =>
      api(`/organizations/${org}/bots/${botId}/sources`, { method: "POST", body: { type, url, name: url } }),
    onSuccess: async () => {
      toast.success("Crawl queued.");
      setUrl("");
      await refresh();
    },
    onError: (err) => setError(errorMessage(err)),
  });

  async function upload(file: File) {
    setError(null);
    const body = new FormData();
    body.append("type", "upload");
    body.append("file", file);
    body.append("name", file.name);
    try {
      await api(`/organizations/${org}/bots/${botId}/sources`, { method: "POST", body });
      toast.success("Upload queued.");
      await refresh();
    } catch (err) {
      setError(errorMessage(err));
    }
  }

  return (
    <>
      <PageHeader title={bot.data?.name ?? "Knowledge"} description="Upload documents, crawl a site, or add FAQs." />
      <BotNav org={org} botId={botId} />
      <FormError message={error} />
      <div className="mb-6 grid gap-4 lg:grid-cols-3">
        <Card>
          <CardHeader>
            <CardTitle>Upload</CardTitle>
            <CardDescription>PDF, DOCX, TXT or Markdown, up to 20 MB.</CardDescription>
          </CardHeader>
          <CardContent>
            <Label htmlFor="source-file">File</Label>
            <Input id="source-file" type="file" accept=".pdf,.docx,.txt,.md,.markdown" onChange={(event) => event.target.files?.[0] && void upload(event.target.files[0])} />
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>Website</CardTitle>
            <CardDescription>Crawl a URL or import a sitemap.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-2">
            <Label htmlFor="source-url">URL</Label>
            <Input id="source-url" value={url} onChange={(event) => setUrl(event.target.value)} />
            <div className="flex gap-2">
              <Button size="sm" onClick={() => crawl.mutate("url")} disabled={!url}>
                Crawl
              </Button>
              <Button size="sm" variant="outline" onClick={() => crawl.mutate("sitemap")} disabled={!url}>
                Sitemap
              </Button>
            </div>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle>FAQ</CardTitle>
            <CardDescription>Manual entries become searchable after ingestion.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-2">
            <Label htmlFor="faq-q">Question</Label>
            <Input id="faq-q" value={question} onChange={(event) => setQuestion(event.target.value)} />
            <Label htmlFor="faq-a">Answer</Label>
            <Textarea id="faq-a" value={answer} onChange={(event) => setAnswer(event.target.value)} />
            <Button size="sm" onClick={() => faq.mutate()} disabled={!question || !answer}>
              Add FAQ
            </Button>
          </CardContent>
        </Card>
      </div>
      <QueryState query={sources} isEmpty={(items) => items.length === 0} empty={<EmptyState title="No sources yet" />}>
        {(items) => (
          <ul className="divide-y divide-border rounded-xl border border-border bg-card">
            {items.map((source) => (
              <li key={source.id} className="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <p className="font-medium">{source.name}</p>
                  <p className="text-sm text-muted-foreground">{source.type}</p>
                  {source.error ? <p className="text-sm text-destructive">{source.error}</p> : null}
                </div>
                <div className="flex items-center gap-2">
                  <Badge variant={source.status === "ready" ? "success" : source.status === "failed" ? "destructive" : "secondary"}>{source.status}</Badge>
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() =>
                      void api(`/organizations/${org}/bots/${botId}/sources/${source.id}/resync`, { method: "POST" }).then(() => refresh())
                    }
                  >
                    Re-sync
                  </Button>
                  <Button
                    size="sm"
                    variant="destructive"
                    onClick={() =>
                      void api(`/organizations/${org}/bots/${botId}/sources/${source.id}`, { method: "DELETE" }).then(() => refresh())
                    }
                  >
                    Delete
                  </Button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </QueryState>
    </>
  );
}
