import ArticleForm from '@/Components/ArticleForm';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import type { Auth, Category } from '@/types';

type NewArticleProps = {
  auth: Auth;
  categories: Category[];
};

export default function NewArticle({ auth, categories }: NewArticleProps) {
  return (
    <AuthenticatedLayout
      user={auth.user}
      header={<h2 className="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">New Article</h2>}
      title="New Article"
    >
      <div className="py-12">
        <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
          <div className="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
            <ArticleForm categories={categories} />
          </div>
        </div>
      </div>
    </AuthenticatedLayout>
  );
}
