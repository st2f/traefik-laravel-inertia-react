import ActionButton from '@/Components/ActionButton';
import CodeHighlighter from '@/Components/CodeHighlight';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectMenu from '@/Components/SelectMenu';
import TextArea from '@/Components/TextArea';
import TextInput from '@/Components/TextInput';
import type { Article, Category } from '@/types';
import { Transition } from '@headlessui/react';
import { useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';

type ArticleFormProps = {
  categories: Category[];
  /** The article to edit. Without it, the form creates a new one. */
  article?: Article;
};

export default function ArticleForm({ categories, article }: ArticleFormProps) {
  const { data, setData, post, patch, errors, recentlySuccessful } = useForm({
    title: article?.title ?? '',
    category: article ? String(article.category) : '',
    content: article?.content ?? '',
  });
  const [preview, setPreview] = useState(false);

  const categoryItems = categories.map(({ categoryId, categoryName }) => ({
    value: String(categoryId),
    label: categoryName,
  }));

  function submit(e: FormEvent) {
    e.preventDefault();
    if (article) {
      patch(route('article.update', { id: article.id }));
    } else {
      post(route('article.create'));
    }
  }

  const titleLabel = <InputLabel htmlFor="title" value="Title" />;

  return (
    <form onSubmit={submit} className="space-y-6">
      <div>
        {article ? (
          <a href={route('article', { id: article.id })}>
            <span className="inline-flex items-baseline">
              <img src="/images/external.svg" alt="" className="self-center w-5 h-5 rounded-full mx-1" />
              <span>{titleLabel}</span>
            </span>
          </a>
        ) : titleLabel}
        <TextInput
          id="title"
          className="mt-1 block w-full"
          value={data.title}
          onChange={e => setData('title', e.target.value)}
          isFocused
          autoComplete="title"
        />
        <InputError className="mt-2" message={errors.title} />
      </div>

      <div>
        <InputLabel htmlFor="category" value="Category" />
        <SelectMenu
          id="category"
          items={categoryItems}
          selectedValue={data.category}
          className="mt-1 block w-full"
          onChange={e => setData('category', e.target.value)}
        />
        <InputError className="mt-2" message={errors.category} />
      </div>

      <div>
        <div className="flex items-start justify-between">
          <div className="flex space-x-2">
            <ActionButton type="button" active={!preview} id="contentInput" onClick={() => setPreview(false)}>Content</ActionButton>
            <ActionButton type="button" active={preview} id="contentPreview" onClick={() => setPreview(true)}>Preview</ActionButton>
          </div>
          <div>
            <PrimaryButton>Save</PrimaryButton>
            <Transition
              show={recentlySuccessful}
              enter="transition ease-in-out"
              enterFrom="opacity-0"
              leave="transition ease-in-out"
              leaveTo="opacity-0"
            >
              <p className="text-sm text-gray-600 dark:text-gray-400">Saved.</p>
            </Transition>
          </div>
        </div>

        {preview ? (
          <div className="pt-3 pb-3 block w-full border-gray-300 dark:border-gray-700 rounded-md shadow-sm">
            <hr />
            <CodeHighlighter codeToHighlight={data.content} />
          </div>
        ) : (
          <TextArea
            id="content"
            className="mt-1"
            value={data.content}
            onChange={e => setData('content', e.target.value)}
            required
            autoComplete="content"
            rows={15}
            cols={15}
          />
        )}

        <InputError className="mt-2" message={errors.content} />
      </div>
    </form>
  );
}
