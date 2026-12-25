import ArticleForm from '@/Components/ArticleForm';
import DangerButton from '@/Components/DangerButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import type { Article, Auth, Category } from '@/types';
import { router } from '@inertiajs/react';

type EditArticleProps = {
  auth: Auth;
  article: Article;
  categories: Category[];
};

export default function EditArticle({ auth, article, categories }: EditArticleProps) {
  return (
    <AuthenticatedLayout
      user={auth.user}
      header={<h2 className="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Article {article.id} update</h2>}
      title={article.title}
    >
      <div className="py-8 lg:px-20 lg:pe-20 lg:mx-auto">
        <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
          <div className="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
            <ArticleForm key={article.id} article={article} categories={categories} />
            <DangerButton onClick={() => router.delete(route('article.destroy', { id: article.id }))}>delete</DangerButton>
          </div>
        </div>
      </div>
    </AuthenticatedLayout>
  );
}
