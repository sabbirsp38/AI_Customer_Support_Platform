import { KnowledgePage } from "@/features/bots/knowledge";

export default async function Page({ params }: { params: Promise<{ org: string; bot: string }> }) {
  const { org, bot } = await params;
  return <KnowledgePage org={decodeURIComponent(org)} botId={decodeURIComponent(bot)} />;
}
