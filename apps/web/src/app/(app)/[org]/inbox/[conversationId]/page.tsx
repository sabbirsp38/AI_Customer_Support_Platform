import { ConversationPage } from "@/features/inbox/inbox";

export default async function Page({ params }: { params: Promise<{ org: string; conversationId: string }> }) {
  const { org, conversationId } = await params;
  return <ConversationPage org={decodeURIComponent(org)} conversationId={decodeURIComponent(conversationId)} />;
}
