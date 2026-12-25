import PublicLayout from '@/Layouts/PublicLayout';
import CodeHighlighter from '@/Components/CodeHighlight';
import type { Article as ArticleData } from '@/types';

export default function Article({ article }: { article: ArticleData }) {

  return (
    <PublicLayout title={article.title}>

      <div className="text-center py-2">
        <h1>{article.title}</h1>
      </div>

      <hr></hr>

      <div className="pt-3 pb-3">
        <CodeHighlighter
          codeToHighlight={article.content}
        />
      </div>

    </PublicLayout>
  );
}
